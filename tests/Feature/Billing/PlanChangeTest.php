<?php

use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Services\Billing\PlanChange;
use App\Services\Billing\PlanChangeService;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use StandardWebhooks\Webhook;

const PLAN_CHANGE_SECRET = 'whsec_dGVzdC1wb2xhci13ZWJob29rLXNlY3JldC0xMjM0NQ==';
const PLAN_CHANGE_URL = 'https://sandbox-api.polar.sh/v1/subscriptions/sub_1';

beforeEach(function () {
    config([
        'webhook-client.configs.0.signing_secret' => PLAN_CHANGE_SECRET,
        'billing.polar.access_token' => 'polar_oat_test',
        'billing.polar.server' => 'sandbox',
        'billing.polar.api_version' => '2026-10',
        'billing.polar.locked_retry_ms' => 0,
        'billing.plans.starter.products' => ['monthly' => 'prod-starter-m', 'yearly' => 'prod-starter-y'],
        'billing.plans.pro.products' => ['monthly' => 'prod-pro-m', 'yearly' => 'prod-pro-y'],
        'billing.plans.starter.prices' => ['monthly' => 1900, 'yearly' => 18000],
        'billing.plans.pro.prices' => ['monthly' => 12900, 'yearly' => 123600],
    ]);
});

/**
 * An organization with an owner, subscribed to `$productId`, halfway through its billing period.
 *
 * @return array{0: Organization, 1: \App\Models\User}
 */
function subscribedOrganization(string $productId, array $state = []): array
{
    [$organization, $owner] = organizationWithOwner();
    $yearly = str_ends_with($productId, '-y');
    $half = $yearly ? 182 : 15;

    $organization->forceFill($state + [
        'plan' => OrganizationPlan::forProduct($productId),
        'polar_customer_id' => 'cus_1',
        'polar_subscription_id' => 'sub_1',
        'polar_product_id' => $productId,
        'subscription_status' => 'active',
        'subscription_period_starts_at' => now()->subDays($half),
        'subscription_ends_at' => now()->addDays($half),
        'polar_synced_at' => now()->subHour(),
    ])->save();

    return [$organization->fresh(), $owner];
}

/** What Polar returns or sends for the subscription after a change. */
function changedSubscription(Organization $organization, string $productId, ?array $pendingUpdate = null, array $overrides = []): array
{
    return array_replace([
        'id' => 'sub_1',
        'status' => 'active',
        'product_id' => $productId,
        'customer_id' => 'cus_1',
        'discount_id' => null,
        'current_period_start' => now()->subDays(15)->toIso8601ZuluString(),
        'current_period_end' => now()->addDays(15)->startOfSecond()->toIso8601ZuluString(),
        'cancel_at_period_end' => false,
        'created_at' => now()->subMonth()->toIso8601ZuluString(),
        'modified_at' => now()->toIso8601ZuluString(),
        'pending_update' => $pendingUpdate,
        'metadata' => ['organization_id' => $organization->id],
        'customer' => ['id' => 'cus_1', 'external_id' => (string) $organization->id],
    ], $overrides);
}

function sendSignedPolarEvent($test, array $event)
{
    $body = json_encode($event, JSON_THROW_ON_ERROR);
    $id = 'msg_'.Str::random(12);
    $timestamp = time();

    return $test->call('POST', '/webhooks/polar', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_WEBHOOK_ID' => $id,
        'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        'HTTP_WEBHOOK_SIGNATURE' => (new Webhook(PLAN_CHANGE_SECRET))->sign($id, $timestamp, $body),
    ], $body);
}

function planChangeFor(Organization $organization, string $plan, string $interval, bool $atRenewal = false): PlanChange
{
    return app(PlanChangeService::class)->preview($organization, OrganizationPlan::from($plan), $interval, $atRenewal);
}

// --- Which changes apply now and which wait for renewal ----------------------------

test('upgrades apply now and downgrades wait for renewal, including the mixed moves', function (string $from, string $plan, string $interval, string $timing) {
    [$organization] = subscribedOrganization($from);

    expect(planChangeFor($organization, $plan, $interval)->timing)->toBe($timing);
})->with([
    'starter monthly -> pro monthly' => ['prod-starter-m', 'pro', 'monthly', PlanChange::NOW],
    'starter monthly -> pro yearly' => ['prod-starter-m', 'pro', 'yearly', PlanChange::NOW],
    'starter monthly -> starter yearly' => ['prod-starter-m', 'starter', 'yearly', PlanChange::NOW],
    'pro monthly -> pro yearly' => ['prod-pro-m', 'pro', 'yearly', PlanChange::NOW],
    'starter yearly -> pro yearly' => ['prod-starter-y', 'pro', 'yearly', PlanChange::NOW],
    'pro monthly -> starter monthly' => ['prod-pro-m', 'starter', 'monthly', PlanChange::RENEWAL],
    'pro yearly -> starter yearly' => ['prod-pro-y', 'starter', 'yearly', PlanChange::RENEWAL],
    'starter yearly -> starter monthly' => ['prod-starter-y', 'starter', 'monthly', PlanChange::RENEWAL],
    'pro yearly -> pro monthly' => ['prod-pro-y', 'pro', 'monthly', PlanChange::RENEWAL],
    // Polar's `auto` would charge a full Starter year now and drop Pro at once.
    'pro monthly -> starter yearly' => ['prod-pro-m', 'starter', 'yearly', PlanChange::RENEWAL],
    // Pro yearly (now) is offered alongside; Pro monthly mid-year waits for the paid year to end.
    'starter yearly -> pro monthly' => ['prod-starter-y', 'pro', 'monthly', PlanChange::RENEWAL],
]);

test('an upgrade can be deferred to renewal on request', function () {
    [$organization] = subscribedOrganization('prod-starter-m');

    expect(planChangeFor($organization, 'pro', 'monthly', atRenewal: true)->prorationBehavior())->toBe('next_period');
});

test('the estimate follows Polar proration for the rest of the period', function () {
    [$organization] = subscribedOrganization('prod-starter-m');

    // Same period: (Pro 129 - Starter 19) x half the month left.
    expect(planChangeFor($organization, 'pro', 'monthly')->estimatedChargeNow)->toBeBetween(5400, 5600);
    // Monthly -> yearly: Starter yearly 180 minus the unused half of the 19 month; the cycle restarts.
    $yearly = planChangeFor($organization, 'starter', 'yearly');
    expect($yearly->estimatedChargeNow)->toBeBetween(16950, 17150)
        ->and($yearly->nextChargeAt?->isSameDay(now()->addYear()))->toBeTrue();
    // A change at renewal charges nothing today; the new price is charged on the renewal date.
    $later = planChangeFor($organization, 'pro', 'monthly', atRenewal: true);
    expect($later->estimatedChargeNow)->toBe(0)
        ->and($later->nextCharge)->toBe(12900)
        ->and($later->nextChargeAt?->isSameDay($organization->subscription_ends_at))->toBeTrue();
});

// --- Applying a change -------------------------------------------------------------

test('confirming an upgrade charges now through Polar and moves the plan at once', function () {
    [$organization, $owner] = subscribedOrganization('prod-starter-m');
    Http::fake([PLAN_CHANGE_URL => Http::response(changedSubscription($organization, 'prod-pro-m'))]);

    $this->actingAs($owner)->get(route('organisations.billing.change.confirm', ['plan' => 'pro', 'interval' => 'monthly']))
        ->assertOk()
        ->assertSee('Confirm and pay')
        ->assertSee('Immediately')
        ->assertSee('Switch at renewal instead');

    $this->actingAs($owner)
        ->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly', 'timing' => 'now'])
        ->assertRedirect(route('organisations.billing.show'))
        ->assertSessionHas('success');

    Http::assertSent(fn (HttpRequest $request) => $request->method() === 'PATCH'
        && $request->url() === PLAN_CHANGE_URL
        && $request->hasHeader('Polar-Version', '2026-10')
        && $request['product_id'] === 'prod-pro-m'
        && $request['proration_behavior'] === 'invoice'
        && ! array_key_exists('discount_id', $request->data()));
    Http::assertNotSent(fn (HttpRequest $request) => str_contains($request->url(), '/v1/checkouts/'));

    expect($organization->fresh())
        ->plan->toBe(OrganizationPlan::Pro)
        ->polar_product_id->toBe('prod-pro-m')
        ->polar_subscription_id->toBe('sub_1');
});

test('a downgrade is scheduled for renewal and the current plan is kept until then', function () {
    [$organization, $owner] = subscribedOrganization('prod-pro-m');
    $appliesAt = now()->addDays(15)->startOfSecond();
    Http::fake([PLAN_CHANGE_URL => Http::response(changedSubscription($organization, 'prod-pro-m', [
        'product_id' => 'prod-starter-m', 'applies_at' => $appliesAt->toIso8601ZuluString(), 'seats' => null, 'units' => null,
    ]))]);

    $this->actingAs($owner)->get(route('organisations.billing.change.confirm', ['plan' => 'starter', 'interval' => 'monthly']))
        ->assertOk()
        ->assertSee('Schedule change')
        ->assertDontSee('Confirm and pay');

    $this->actingAs($owner)->post(route('organisations.billing.change'), ['plan' => 'starter', 'interval' => 'monthly', 'timing' => 'renewal'])
        ->assertRedirect(route('organisations.billing.show'));

    Http::assertSent(fn (HttpRequest $request) => $request['proration_behavior'] === 'next_period' && $request['product_id'] === 'prod-starter-m');

    $organization->refresh();
    expect($organization->plan)->toBe(OrganizationPlan::Pro)
        ->and($organization->pending_plan_product_id)->toBe('prod-starter-m')
        ->and($organization->pending_plan_change_at->equalTo($appliesAt))->toBeTrue();

    $this->actingAs($owner)->get(route('organisations.billing.show'))
        ->assertSee('Your plan changes to Starter (monthly)')
        ->assertSee('Cancel scheduled change');
});

test('the webhook applying a scheduled change at renewal moves the plan and clears it', function () {
    [$organization] = subscribedOrganization('prod-pro-m', [
        'pending_plan_product_id' => 'prod-starter-m',
        'pending_plan_change_at' => now(),
    ]);

    sendSignedPolarEvent($this, [
        'type' => 'subscription.updated',
        'data' => changedSubscription($organization, 'prod-starter-m', null, ['modified_at' => now()->addSecond()->toIso8601ZuluString()]),
    ])->assertSuccessful();

    expect($organization->fresh())
        ->plan->toBe(OrganizationPlan::Starter)
        ->pending_plan_product_id->toBeNull()
        ->pending_plan_change_at->toBeNull();
});

test('a scheduled change can be cancelled', function () {
    [$organization, $owner] = subscribedOrganization('prod-pro-m', [
        'pending_plan_product_id' => 'prod-starter-m',
        'pending_plan_change_at' => now()->addDays(15),
    ]);
    Http::fake([PLAN_CHANGE_URL => Http::response(changedSubscription($organization, 'prod-pro-m'))]);

    $this->actingAs($owner)->post(route('organisations.billing.change.cancel'))
        ->assertRedirect(route('organisations.billing.show'))
        ->assertSessionHas('success');

    Http::assertSent(fn (HttpRequest $request) => $request->method() === 'PATCH'
        && array_key_exists('pending_update', $request->data())
        && $request['pending_update'] === null);
    expect($organization->fresh())
        ->plan->toBe(OrganizationPlan::Pro)
        ->pending_plan_product_id->toBeNull();
});

test('a declined upgrade payment changes nothing and offers a card update or renewal instead', function () {
    [$organization, $owner] = subscribedOrganization('prod-starter-m');
    Http::fake([PLAN_CHANGE_URL => Http::response(['error' => 'PaymentFailed', 'detail' => 'Your card was declined.'], 402)]);

    $this->actingAs($owner)
        ->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly', 'timing' => 'now'])
        ->assertRedirect(route('organisations.billing.change.confirm', ['plan' => 'pro', 'interval' => 'monthly']))
        ->assertSessionHas('payment_problem', true);

    // A charge is never sent twice automatically.
    Http::assertSentCount(1);
    expect($organization->fresh()->plan)->toBe(OrganizationPlan::Starter);

    $this->actingAs($owner)->get(route('organisations.billing.change.confirm', ['plan' => 'pro', 'interval' => 'monthly']))
        ->assertSee('Your bank declined this charge')
        ->assertSee('Update card')
        ->assertSee('Switch at renewal instead');
});

test('a locked subscription is retried once and other errors are not retried', function () {
    [$organization, $owner] = subscribedOrganization('prod-starter-m');
    Http::fake([PLAN_CHANGE_URL => Http::sequence()
        ->push(['error' => 'SubscriptionLocked'], 409)
        ->push(changedSubscription($organization, 'prod-pro-m'))]);

    $this->actingAs($owner)->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly']);

    Http::assertSentCount(2);
    expect($organization->fresh()->plan)->toBe(OrganizationPlan::Pro);

    [$other, $otherOwner] = subscribedOrganization('prod-starter-m', ['polar_subscription_id' => 'sub_2', 'polar_customer_id' => 'cus_2']);
    Http::fake(['https://sandbox-api.polar.sh/v1/subscriptions/sub_2' => Http::response(['detail' => 'boom'], 500)]);

    $this->actingAs($otherOwner)->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly'])
        ->assertSessionHas('error');
    Http::assertSentCount(1);
    expect($other->fresh()->plan)->toBe(OrganizationPlan::Starter);
});

test('a discount that must not carry over is removed with the change', function () {
    config(['billing.polar.non_carryover_discounts' => ['disc_starter_promo']]);
    [$organization, $owner] = subscribedOrganization('prod-starter-m', ['polar_discount_id' => 'disc_starter_promo']);
    Http::fake([PLAN_CHANGE_URL => Http::response(changedSubscription($organization, 'prod-pro-m'))]);

    $this->actingAs($owner)->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly']);

    Http::assertSent(fn (HttpRequest $request) => array_key_exists('discount_id', $request->data()) && $request['discount_id'] === null);
});

// --- Guards ------------------------------------------------------------------------

test('a subscribed organization is never sent to a second checkout', function () {
    Http::fake();
    [, $owner] = subscribedOrganization('prod-starter-m');

    $this->actingAs($owner)->post(route('organisations.billing.checkout'), ['plan' => 'pro', 'interval' => 'yearly'])
        ->assertRedirect(route('organisations.billing.change.confirm', ['plan' => 'pro', 'interval' => 'yearly']));

    Http::assertNothingSent();
});

test('a subscription set to end cannot be changed until it is resumed', function () {
    Http::fake();
    [, $owner] = subscribedOrganization('prod-starter-m', ['subscription_cancel_at_period_end' => true]);

    $this->actingAs($owner)->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly'])
        ->assertRedirect(route('organisations.billing.show'))
        ->assertSessionHas('info');

    Http::assertNothingSent();
});

test('changing to the current plan or to Free is refused without calling Polar', function () {
    Http::fake();
    [, $owner] = subscribedOrganization('prod-pro-m');

    $this->actingAs($owner)->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly'])
        ->assertSessionHas('info');
    $this->actingAs($owner)->post(route('organisations.billing.change'), ['plan' => 'free', 'interval' => 'monthly'])
        ->assertSessionHasErrors('plan');

    Http::assertNothingSent();
});

test('a downgrade below current usage warns but removes nothing', function () {
    [$organization, $owner] = subscribedOrganization('prod-pro-m');
    foreach (range(1, 3) as $ignored) {
        addOrganizationMember($organization, OrganizationRole::HrManager);
    }

    $this->actingAs($owner)->get(route('organisations.billing.change.confirm', ['plan' => 'starter', 'interval' => 'monthly']))
        ->assertOk()
        ->assertSee('Starter includes less than you use today')
        ->assertSee('Team members and pending invitations: 4 (limit 3)');
});

test('only members with the billing permission can change plans', function () {
    Http::fake();
    [$organization] = subscribedOrganization('prod-starter-m');
    $hr = addOrganizationMember($organization, OrganizationRole::HrManager)->user;

    $this->actingAs($hr)->get(route('organisations.billing.change.confirm', ['plan' => 'pro', 'interval' => 'monthly']))->assertForbidden();
    $this->actingAs($hr)->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly'])->assertForbidden();
    $this->actingAs($hr)->post(route('organisations.billing.change.cancel'))->assertForbidden();

    Http::assertNothingSent();
});

test('the billing page offers each plan and period with when it takes effect', function () {
    [, $owner] = subscribedOrganization('prod-starter-y');

    $this->actingAs($owner)->get(route('organisations.billing.show'))
        ->assertOk()
        ->assertSee('Billed yearly')
        ->assertSee('Switch to Pro (yearly)')
        ->assertSee('Switch to Pro (monthly)')
        ->assertSee('Switch to monthly billing')
        ->assertSee('Starts now, difference charged today')
        ->assertSee('Starts at renewal, no charge today');
});

test('the change already scheduled is shown as scheduled, not offered again', function () {
    Http::fake();
    [, $owner] = subscribedOrganization('prod-starter-y', [
        'pending_plan_product_id' => 'prod-starter-m',
        'pending_plan_change_at' => now()->addMonths(6),
    ]);

    $this->actingAs($owner)->get(route('organisations.billing.show'))
        ->assertSee('Scheduled: Starter (monthly)')
        ->assertDontSee('Switch to monthly billing');

    $this->actingAs($owner)->get(route('organisations.billing.change.confirm', ['plan' => 'starter', 'interval' => 'monthly']))
        ->assertRedirect(route('organisations.billing.show'))
        ->assertSessionHas('info', 'That change is already scheduled for your renewal date.');

    Http::assertNothingSent();
});
