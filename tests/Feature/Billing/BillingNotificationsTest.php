<?php

use App\Enums\NotificationCategory;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Mail\WorkflowAlertMail;
use App\Models\NotificationPreference;
use App\Models\Organization;
use App\Models\User;
use App\Models\WorkflowNotification;
use App\Services\NotificationInboxService;
use App\Support\OrganizationContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use StandardWebhooks\Webhook;

const BILLING_NOTICE_SECRET = 'whsec_dGVzdC1wb2xhci13ZWJob29rLXNlY3JldC0xMjM0NQ==';

beforeEach(function () {
    Mail::fake();
    config([
        'webhook-client.configs.0.signing_secret' => BILLING_NOTICE_SECRET,
        'billing.polar.access_token' => 'polar_oat_test',
        'billing.polar.server' => 'sandbox',
        'billing.polar.locked_retry_ms' => 0,
        'billing.plans.starter.products' => ['monthly' => 'prod-starter-m', 'yearly' => 'prod-starter-y'],
        'billing.plans.pro.products' => ['monthly' => 'prod-pro-m', 'yearly' => 'prod-pro-y'],
    ]);
});

/** @return array{0: Organization, 1: User} */
function billingNoticeOrganization(?string $productId = null, array $state = []): array
{
    [$organization, $owner] = organizationWithOwner();
    if ($productId) {
        $organization->forceFill($state + [
            'plan' => OrganizationPlan::forProduct($productId),
            'polar_customer_id' => 'cus_1',
            'polar_subscription_id' => 'sub_1',
            'polar_product_id' => $productId,
            'subscription_status' => 'active',
            'subscription_period_starts_at' => now()->subDays(15),
            'subscription_ends_at' => now()->addDays(15),
            'polar_synced_at' => now()->subHour(),
        ])->save();
    }

    return [$organization->fresh(), $owner];
}

function billingNoticeSubscription(Organization $organization, array $overrides = []): array
{
    return array_replace([
        'id' => 'sub_1',
        'status' => 'active',
        'product_id' => 'prod-starter-m',
        'customer_id' => 'cus_1',
        'discount_id' => null,
        'current_period_start' => now()->subDays(15)->toIso8601ZuluString(),
        'current_period_end' => now()->addDays(15)->startOfSecond()->toIso8601ZuluString(),
        'cancel_at_period_end' => false,
        'created_at' => now()->subMonth()->toIso8601ZuluString(),
        'modified_at' => now()->toIso8601ZuluString(),
        'pending_update' => null,
        'metadata' => ['organization_id' => $organization->id],
        'customer' => ['id' => 'cus_1', 'external_id' => (string) $organization->id],
    ], $overrides);
}

function sendBillingWebhook($test, string $type, array $subscription)
{
    $body = json_encode(['type' => $type, 'data' => $subscription], JSON_THROW_ON_ERROR);
    $id = 'msg_'.Str::random(12);
    $timestamp = time();

    return $test->call('POST', '/webhooks/polar', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_WEBHOOK_ID' => $id,
        'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        'HTTP_WEBHOOK_SIGNATURE' => (new Webhook(BILLING_NOTICE_SECRET))->sign($id, $timestamp, $body),
    ], $body)->assertSuccessful();
}

/** @return list<string> titles of the billing notices a user received, sorted (notices made in the same second have no reliable order) */
function billingNoticeTitles(User $user): array
{
    return WorkflowNotification::query()
        ->where('notifiable_id', $user->id)->where('category', NotificationCategory::Billing->value)
        ->orderBy('created_at')->orderBy('id')->get()
        ->map(fn (WorkflowNotification $notice) => $notice->data['title'])->sort()->values()->all();
}

test('a new subscription tells the billing managers and nobody else', function () {
    [$organization, $owner] = billingNoticeOrganization();
    $hr = addOrganizationMember($organization, OrganizationRole::HrManager)->user;

    sendBillingWebhook($this, 'subscription.active', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-y']));

    expect(billingNoticeTitles($owner))->toBe(['Subscription active'])
        ->and(billingNoticeTitles($hr))->toBe([]);
    $notice = WorkflowNotification::query()->where('notifiable_id', $owner->id)->firstOrFail();
    expect($notice->data['message'])->toContain('Pro (yearly)')
        ->and($notice->organization_id)->toBe($organization->id);

    // Informational notices follow the email preference, which is off by default.
    Mail::assertNothingSent();
});

test('a webhook repeating a change already applied does not notify twice', function () {
    [$organization, $owner] = billingNoticeOrganization('prod-starter-m');
    Http::fake(['https://sandbox-api.polar.sh/v1/subscriptions/sub_1' => Http::response(billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m']))]);

    $this->actingAs($owner)->post(route('organisations.billing.change'), ['plan' => 'pro', 'interval' => 'monthly']);
    sendBillingWebhook($this, 'subscription.updated', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m']));
    sendBillingWebhook($this, 'subscription.updated', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m']));

    expect(billingNoticeTitles($owner))->toBe(['Plan changed']);
    expect(WorkflowNotification::query()->where('notifiable_id', $owner->id)->value('data')['message'])
        ->toContain('from Starter (monthly) to Pro (monthly)');
});

test('scheduling and cancelling a plan change are both announced', function () {
    [$organization, $owner] = billingNoticeOrganization('prod-pro-m');
    $pending = ['product_id' => 'prod-starter-m', 'applies_at' => now()->addDays(15)->toIso8601ZuluString(), 'seats' => null, 'units' => null];

    sendBillingWebhook($this, 'subscription.updated', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'pending_update' => $pending]));
    sendBillingWebhook($this, 'subscription.updated', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'modified_at' => now()->addSecond()->toIso8601ZuluString()]));

    expect(billingNoticeTitles($owner))->toBe(['Plan change scheduled', 'Scheduled plan change cancelled']);
});

test('a scheduled change applied at renewal is announced as a plan change', function () {
    [$organization, $owner] = billingNoticeOrganization('prod-pro-m', ['pending_plan_product_id' => 'prod-starter-m', 'pending_plan_change_at' => now()]);

    sendBillingWebhook($this, 'subscription.updated', billingNoticeSubscription($organization, ['product_id' => 'prod-starter-m']));

    expect(billingNoticeTitles($owner))->toBe(['Plan changed']);
});

test('cancelling at period end and resuming are announced', function () {
    [$organization, $owner] = billingNoticeOrganization('prod-starter-m');

    sendBillingWebhook($this, 'subscription.canceled', billingNoticeSubscription($organization, ['cancel_at_period_end' => true]));
    sendBillingWebhook($this, 'subscription.uncanceled', billingNoticeSubscription($organization, ['modified_at' => now()->addSecond()->toIso8601ZuluString()]));

    expect(billingNoticeTitles($owner))->toBe(['Subscription resumed', 'Subscription set to end']);
});

test('a failed payment is always emailed and recovery is announced', function () {
    [$organization, $owner] = billingNoticeOrganization('prod-starter-m');

    sendBillingWebhook($this, 'subscription.past_due', billingNoticeSubscription($organization, ['status' => 'past_due']));
    sendBillingWebhook($this, 'subscription.active', billingNoticeSubscription($organization, ['modified_at' => now()->addSecond()->toIso8601ZuluString()]));

    expect(billingNoticeTitles($owner))->toBe(['Payment failed', 'Payment received']);
    // Payment failure ignores the (off) email preference; the recovery notice does not.
    Mail::assertSent(WorkflowAlertMail::class, fn (WorkflowAlertMail $mail) => $mail->hasTo($owner->email)
        && $mail->title === 'Payment failed'
        && $mail->actionUrl === route('organisations.billing.show'));
    Mail::assertSent(WorkflowAlertMail::class, 1);
});

test('the end of a subscription is always emailed and says nothing was deleted', function () {
    [$organization, $owner] = billingNoticeOrganization('prod-pro-m');

    sendBillingWebhook($this, 'subscription.revoked', billingNoticeSubscription($organization, ['status' => 'canceled', 'product_id' => 'prod-pro-m']));

    expect($organization->fresh()->plan)->toBe(OrganizationPlan::Free)
        ->and(billingNoticeTitles($owner))->toBe(['Subscription ended']);
    Mail::assertSent(WorkflowAlertMail::class, fn (WorkflowAlertMail $mail) => $mail->title === 'Subscription ended'
        && str_contains($mail->alertMessage, 'Nothing was deleted'));
});

test('informational billing notices are emailed when the owner turns billing emails on', function () {
    [$organization, $owner] = billingNoticeOrganization();
    NotificationPreference::query()->create(['user_id' => $owner->id, 'category' => NotificationCategory::Billing->value, 'email_enabled' => true]);

    sendBillingWebhook($this, 'subscription.active', billingNoticeSubscription($organization, ['product_id' => 'prod-starter-m']));

    Mail::assertSent(WorkflowAlertMail::class, fn (WorkflowAlertMail $mail) => $mail->title === 'Subscription active');
});

test('billing notices appear in the owner inbox and link to Billing', function () {
    [$organization, $owner] = billingNoticeOrganization();
    sendBillingWebhook($this, 'subscription.active', billingNoticeSubscription($organization, ['product_id' => 'prod-starter-m']));

    $this->actingAs($owner)->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Subscription active')
        ->assertSee(route('organisations.billing.show'), false);

    $inbox = app(OrganizationContext::class)->runInOrganization($organization,
        fn () => app(NotificationInboxService::class)->query($owner)->where('category', 'billing')->count());
    expect($inbox)->toBe(1);
});

test('only members who manage billing see the billing email setting', function () {
    [$organization, $owner] = billingNoticeOrganization();
    $hr = addOrganizationMember($organization, OrganizationRole::HrManager)->user;

    $this->actingAs($owner)->get(route('settings.edit'))->assertOk()->assertSee('Billing and subscription');
    $this->actingAs($hr)->get(route('settings.edit'))->assertOk()->assertDontSee('Billing and subscription');
});

test('a notice failure never blocks the plan change itself', function () {
    [$organization] = billingNoticeOrganization();
    $this->mock(App\Services\WorkflowNotificationService::class)
        ->shouldReceive('organizationBilling')->andThrow(new RuntimeException('mail outage'));

    sendBillingWebhook($this, 'subscription.active', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m']));

    expect($organization->fresh()->plan)->toBe(OrganizationPlan::Pro);
});

/** @return list<string> titles of the admin subscription notices a user received, sorted */
function adminSubscriptionTitles(User $admin): array
{
    return WorkflowNotification::query()
        ->where('notifiable_id', $admin->id)->where('category', NotificationCategory::AdminSubscription->value)
        ->orderBy('created_at')->orderBy('id')->get()
        ->map(fn (WorkflowNotification $notice) => $notice->data['title'])->sort()->values()->all();
}

test('admins are told about new subscriptions, plan changes and cancellations', function () {
    $admin = User::factory()->admin()->create();
    [$organization, $owner] = billingNoticeOrganization();
    $organization->forceFill(['name' => 'Acme Hiring'])->save();

    sendBillingWebhook($this, 'subscription.active', billingNoticeSubscription($organization, ['product_id' => 'prod-starter-m']));
    sendBillingWebhook($this, 'subscription.updated', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'modified_at' => now()->addSecond()->toIso8601ZuluString()]));
    sendBillingWebhook($this, 'subscription.canceled', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'cancel_at_period_end' => true, 'modified_at' => now()->addSeconds(2)->toIso8601ZuluString()]));
    sendBillingWebhook($this, 'subscription.uncanceled', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'modified_at' => now()->addSeconds(3)->toIso8601ZuluString()]));

    $messages = WorkflowNotification::query()->where('notifiable_id', $admin->id)->pluck('data')
        ->mapWithKeys(fn (array $data) => [$data['title'] => $data['message']]);
    expect($messages->keys()->sort()->values()->all())->toBe([
        'New subscription', 'Subscription cancellation withdrawn', 'Subscription cancelled', 'Subscription plan changed',
    ])
        ->and($messages['New subscription'])->toBe('Acme Hiring subscribed to Starter (monthly).')
        ->and($messages['Subscription plan changed'])->toBe('Acme Hiring moved from Starter (monthly) to Pro (monthly).')
        ->and($messages['Subscription cancelled'])->toContain('Acme Hiring cancelled Pro (monthly). It stays active until');

    // Admins are not organization members: the owner's notices stay with the owner.
    expect(billingNoticeTitles($admin))->toBe([])
        ->and(adminSubscriptionTitles($owner))->toBe([]);
});

test('admins are told about failed payments and subscriptions ending, but not scheduled changes', function () {
    $admin = User::factory()->admin()->create();
    [$organization] = billingNoticeOrganization('prod-pro-m');
    $pending = ['product_id' => 'prod-starter-m', 'applies_at' => now()->addDays(15)->toIso8601ZuluString(), 'seats' => null, 'units' => null];

    sendBillingWebhook($this, 'subscription.updated', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'pending_update' => $pending]));
    sendBillingWebhook($this, 'subscription.past_due', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'status' => 'past_due', 'modified_at' => now()->addSecond()->toIso8601ZuluString()]));
    sendBillingWebhook($this, 'subscription.revoked', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-m', 'status' => 'canceled', 'modified_at' => now()->addSeconds(2)->toIso8601ZuluString()]));

    expect(collect(adminSubscriptionTitles($admin))->sort()->values()->all())->toBe(['Subscription ended', 'Subscription payment failed']);
});

test('admin subscription notices show in the admin inbox, follow the email setting and link to organizations', function () {
    $admin = User::factory()->admin()->create();
    [$organization] = billingNoticeOrganization();

    sendBillingWebhook($this, 'subscription.active', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-y']));
    Mail::assertNotSent(WorkflowAlertMail::class, fn (WorkflowAlertMail $mail) => $mail->hasTo($admin->email));

    $this->actingAs($admin)->get(route('notifications.index'))
        ->assertOk()->assertSee('New subscription')
        ->assertSee(route('admin.users.organizations'), false);
    $this->actingAs($admin)->get(route('settings.edit'))->assertOk()->assertSee('Organization subscriptions');

    NotificationPreference::query()->create(['user_id' => $admin->id, 'category' => NotificationCategory::AdminSubscription->value, 'email_enabled' => true]);
    sendBillingWebhook($this, 'subscription.canceled', billingNoticeSubscription($organization, ['product_id' => 'prod-pro-y', 'cancel_at_period_end' => true, 'modified_at' => now()->addSecond()->toIso8601ZuluString()]));

    Mail::assertSent(WorkflowAlertMail::class, fn (WorkflowAlertMail $mail) => $mail->hasTo($admin->email)
        && $mail->title === 'Subscription cancelled'
        && $mail->actionUrl === route('admin.users.organizations'));
});
