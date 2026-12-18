<?php

use App\Enums\JobStatus;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Enums\ApplicationDocumentType;
use App\Models\ApplicationForm;
use App\Models\Job;
use App\Models\Organization;
use App\Models\Scopes\OrganizationScope;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Services\Billing\PlanLimits;
use App\Support\OrganizationContext;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use StandardWebhooks\Webhook;

const POLAR_TEST_SECRET = 'whsec_dGVzdC1wb2xhci13ZWJob29rLXNlY3JldC0xMjM0NQ==';

beforeEach(function () {
    config([
        'webhook-client.configs.0.signing_secret' => POLAR_TEST_SECRET,
        'billing.polar.access_token' => 'polar_oat_test',
        'billing.polar.server' => 'sandbox',
        'billing.plans.starter.products' => ['monthly' => 'prod-starter-m', 'yearly' => 'prod-starter-y'],
        'billing.plans.pro.products' => ['monthly' => 'prod-pro-m', 'yearly' => 'prod-pro-y'],
    ]);
});

/** @param array<string, mixed> $overrides */
function polarSubscription(Organization $organization, array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 'sub_1',
        'status' => 'active',
        'product_id' => 'prod-starter-m',
        'customer_id' => 'cus_1',
        'current_period_end' => now()->addMonth()->startOfSecond()->toIso8601ZuluString(),
        'cancel_at_period_end' => false,
        'created_at' => now()->subMinute()->toIso8601ZuluString(),
        'modified_at' => now()->toIso8601ZuluString(),
        'metadata' => ['organization_id' => $organization->id],
        'customer' => ['id' => 'cus_1', 'external_id' => (string) $organization->id],
    ], $overrides);
}

/** Posts a webhook signed the way Polar signs it. */
function postPolarWebhook($test, array $event, string $secret = POLAR_TEST_SECRET)
{
    $body = json_encode($event, JSON_THROW_ON_ERROR);
    $id = 'msg_'.Str::random(12);
    $timestamp = time();
    $signature = (new Webhook($secret))->sign($id, $timestamp, $body);

    return $test->call('POST', '/webhooks/polar', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_WEBHOOK_ID' => $id,
        'HTTP_WEBHOOK_TIMESTAMP' => (string) $timestamp,
        'HTTP_WEBHOOK_SIGNATURE' => $signature,
    ], $body);
}

function setPlan(Organization $organization, OrganizationPlan $plan): void
{
    $organization->forceFill(['plan' => $plan])->save();
}

// --- Webhooks ---------------------------------------------------------------

test('a signed subscription.active webhook upgrades the organization', function () {
    [$organization] = organizationWithOwner();

    postPolarWebhook($this, ['type' => 'subscription.active', 'timestamp' => now()->toIso8601ZuluString(), 'data' => polarSubscription($organization)])
        ->assertOk();

    $organization->refresh();
    expect($organization->plan)->toBe(OrganizationPlan::Starter)
        ->and($organization->polar_customer_id)->toBe('cus_1')
        ->and($organization->polar_subscription_id)->toBe('sub_1')
        ->and($organization->subscription_status)->toBe('active')
        ->and($organization->subscription_ends_at?->isFuture())->toBeTrue();
});

test('a webhook with a wrong signature is rejected and changes nothing', function () {
    [$organization] = organizationWithOwner();

    postPolarWebhook($this, ['type' => 'subscription.active', 'data' => polarSubscription($organization)], 'whsec_'.base64_encode('not-the-secret'))
        ->assertStatus(500);

    expect($organization->refresh()->plan)->toBe(OrganizationPlan::Free)
        ->and(DB::table('webhook_calls')->count())->toBe(0);
});

test('a webhook signed with a legacy Polar secret is accepted', function () {
    [$organization] = organizationWithOwner();
    $secret = 'polar_whs_legacySecretValue';
    config(['webhook-client.configs.0.signing_secret' => $secret]);

    postPolarWebhook($this, ['type' => 'subscription.active', 'data' => polarSubscription($organization)], base64_encode($secret))
        ->assertOk();

    expect($organization->refresh()->plan)->toBe(OrganizationPlan::Starter);
});

test('a revoked subscription returns the organization to Free', function () {
    [$organization] = organizationWithOwner();
    postPolarWebhook($this, ['type' => 'subscription.active', 'data' => polarSubscription($organization)])->assertOk();

    postPolarWebhook($this, ['type' => 'subscription.revoked', 'data' => polarSubscription($organization, [
        'status' => 'canceled',
        'modified_at' => now()->addMinute()->toIso8601ZuluString(),
    ])])->assertOk();

    $organization->refresh();
    expect($organization->plan)->toBe(OrganizationPlan::Free)
        ->and($organization->polar_subscription_id)->toBeNull()
        ->and($organization->polar_customer_id)->toBe('cus_1');
});

test('a cancellation at period end keeps the paid plan until Polar revokes it', function () {
    [$organization] = organizationWithOwner();

    postPolarWebhook($this, ['type' => 'subscription.canceled', 'data' => polarSubscription($organization, [
        'product_id' => 'prod-pro-y',
        'cancel_at_period_end' => true,
    ])])->assertOk();

    $organization->refresh();
    expect($organization->plan)->toBe(OrganizationPlan::Pro)
        ->and($organization->subscription_cancel_at_period_end)->toBeTrue();
});

test('an older webhook arriving late does not overwrite newer state', function () {
    [$organization] = organizationWithOwner();
    postPolarWebhook($this, ['type' => 'subscription.revoked', 'data' => polarSubscription($organization, ['status' => 'canceled'])])->assertOk();

    postPolarWebhook($this, ['type' => 'subscription.active', 'data' => polarSubscription($organization, [
        'modified_at' => now()->subHour()->toIso8601ZuluString(),
    ])])->assertOk();

    expect($organization->refresh()->plan)->toBe(OrganizationPlan::Free);
});

test('a subscription for an unmapped product never grants a paid plan', function () {
    [$organization] = organizationWithOwner();

    postPolarWebhook($this, ['type' => 'subscription.active', 'data' => polarSubscription($organization, ['product_id' => 'someone-elses-product'])])
        ->assertOk();

    expect($organization->refresh()->plan)->toBe(OrganizationPlan::Free);
});

test('non-subscription events are stored and ignored', function () {
    [$organization] = organizationWithOwner();

    postPolarWebhook($this, ['type' => 'order.created', 'data' => ['id' => 'order_1']])->assertOk();

    expect($organization->refresh()->plan)->toBe(OrganizationPlan::Free)
        ->and(DB::table('webhook_calls')->count())->toBe(1);
});

// --- Billing page, checkout and portal --------------------------------------

test('the owner sees the billing page with plan usage', function () {
    [$organization, $owner] = organizationWithOwner();

    $response = $this->actingAs($owner)->get(route('organisations.billing.show'))
        ->assertOk()
        ->assertSee('Current plan')
        ->assertSee('1 of 1')
        ->assertSee('Upgrade to Starter')
        ->assertSee(route('organisations.billing.show'), false);

    // The Upgrade form's redirect to Polar's hosted checkout must not be blocked by CSP.
    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("form-action 'self' https://polar.sh https://*.polar.sh");
});

test('members without the billing permission cannot see or change billing', function () {
    [$organization] = organizationWithOwner();
    setPlan($organization, OrganizationPlan::Pro);
    $hr = addOrganizationMember($organization, OrganizationRole::HrManager)->user;

    $this->actingAs($hr)->get(route('organisations.billing.show'))->assertForbidden();
    $this->actingAs($hr)->post(route('organisations.billing.checkout'), ['plan' => 'starter', 'interval' => 'monthly'])->assertForbidden();
    $this->actingAs($hr)->post(route('organisations.billing.portal'))->assertForbidden();
    $this->actingAs($hr)->get(route('organisations.dashboard'))->assertDontSee(route('organisations.billing.show'), false);
});

test('checkout sends the owner to Polar for their organization', function () {
    Http::fake(['sandbox-api.polar.sh/v1/checkouts/*' => Http::response(['id' => 'chk_1', 'url' => 'https://sandbox.polar.sh/checkout/chk_1'], 201)]);
    [$organization, $owner] = organizationWithOwner();

    $this->actingAs($owner)
        ->post(route('organisations.billing.checkout'), ['plan' => 'pro', 'interval' => 'yearly'])
        ->assertRedirect('https://sandbox.polar.sh/checkout/chk_1');

    Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://sandbox-api.polar.sh/v1/checkouts/'
        && $request->hasHeader('Authorization', 'Bearer polar_oat_test')
        && $request['products'] === ['prod-pro-y']
        && $request['external_customer_id'] === (string) $organization->id
        && $request['metadata']['organization_id'] === $organization->id
        && str_starts_with($request['success_url'], route('organisations.billing.show')));
});

test('checkout rejects unknown plans and does not start a second subscription', function () {
    Http::fake();
    [$organization, $owner] = organizationWithOwner();

    $this->actingAs($owner)->post(route('organisations.billing.checkout'), ['plan' => 'free', 'interval' => 'monthly'])
        ->assertSessionHasErrors('plan');

    // A subscribed organization is sent to the in-place plan change, never a second checkout.
    setPlan($organization, OrganizationPlan::Starter);
    $this->actingAs($owner)->post(route('organisations.billing.checkout'), ['plan' => 'pro', 'interval' => 'monthly'])
        ->assertRedirect(route('organisations.billing.change.confirm', ['plan' => 'pro', 'interval' => 'monthly']));

    Http::assertNothingSent();
});

test('a Polar outage during checkout shows an error instead of failing', function () {
    Http::fake(['*' => Http::response(['detail' => 'boom'], 500)]);
    [, $owner] = organizationWithOwner();

    $this->actingAs($owner)->post(route('organisations.billing.checkout'), ['plan' => 'starter', 'interval' => 'monthly'])
        ->assertRedirect(route('organisations.billing.show'))
        ->assertSessionHas('error');
});

test('manage subscription opens the Polar customer portal for the organization customer', function () {
    Http::fake(['sandbox-api.polar.sh/v1/customer-sessions/*' => Http::response(['customer_portal_url' => 'https://sandbox.polar.sh/portal/abc'], 201)]);
    [$organization, $owner] = organizationWithOwner();
    $organization->forceFill(['plan' => OrganizationPlan::Starter, 'polar_customer_id' => 'cus_1'])->save();

    $this->actingAs($owner)->post(route('organisations.billing.portal'))
        ->assertRedirect('https://sandbox.polar.sh/portal/abc');

    Http::assertSent(fn (HttpRequest $request) => $request['customer_id'] === 'cus_1');
});

// --- Plan limits -------------------------------------------------------------

test('a free organization cannot invite beyond its one seat', function () {
    Notification::fake();
    [$organization, $owner] = organizationWithOwner();

    $this->actingAs($owner)
        ->post(route('organisations.team.invitations.store'), ['email' => 'teammate@example.com', 'role' => 'recruiter'])
        ->assertSessionHasErrors('email');

    expect(TeamInvitation::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $organization->id)->count())->toBe(0);
});

test('starter allows three seats, counting pending invitations', function () {
    Notification::fake();
    [$organization, $owner] = organizationWithOwner();
    setPlan($organization, OrganizationPlan::Starter);

    foreach (['a@example.com', 'b@example.com'] as $email) {
        $this->actingAs($owner)->post(route('organisations.team.invitations.store'), ['email' => $email, 'role' => 'recruiter'])
            ->assertSessionHasNoErrors();
    }

    // Re-sending an existing invite replaces it rather than using another seat.
    $this->actingAs($owner)->post(route('organisations.team.invitations.store'), ['email' => 'b@example.com', 'role' => 'recruiter'])
        ->assertSessionHasNoErrors();

    $this->actingAs($owner)->post(route('organisations.team.invitations.store'), ['email' => 'c@example.com', 'role' => 'recruiter'])
        ->assertSessionHasErrors('email');
});

test('a free organization can keep two jobs open but not a third', function () {
    [$organization, $owner] = organizationWithOwner();
    $limits = app(PlanLimits::class);
    $makeJob = fn (JobStatus $status) => app(OrganizationContext::class)->runInOrganization($organization, fn () => $owner->jobs()->create([
        'organization_id' => $organization->id,
        'title' => 'Role '.Str::random(4),
        'description' => '<p>Role description.</p>',
        'company' => $organization->name,
        'country_code' => 'NG',
        'employment_type' => 'full_time',
        'start_date' => today(),
        'due_date' => today()->addDays(14),
        'status' => $status,
    ]));

    $makeJob(JobStatus::Open);
    $makeJob(JobStatus::Draft);
    expect(fn () => $limits->assertCanOpenJob($organization))->not->toThrow(ValidationException::class);

    $second = $makeJob(JobStatus::Open);
    expect(fn () => $limits->assertCanOpenJob($organization))->toThrow(ValidationException::class)
        // re-saving a job that is already open is not a new open job
        ->and(fn () => $limits->assertCanOpenJob($organization, $second))->not->toThrow(ValidationException::class);

    setPlan($organization, OrganizationPlan::Pro);
    expect(fn () => $limits->assertCanOpenJob($organization->refresh()))->not->toThrow(ValidationException::class);
});

test('a job stops taking applications once its monthly cap is reached', function () {
    config(['billing.plans.free.limits.applicants_per_job_month' => 1]);
    [$organization, $owner] = organizationWithOwner();
    $job = app(OrganizationContext::class)->runInOrganization($organization, fn () => $owner->jobs()->create([
        'organization_id' => $organization->id,
        'title' => 'Capped Role',
        'description' => '<p>Role description.</p>',
        'company' => $organization->name,
        'country_code' => 'NG',
        'employment_type' => 'full_time',
        'start_date' => today(),
        'due_date' => today()->addDays(14),
        'status' => JobStatus::Open,
    ]));

    $this->actingAs(User::factory()->create())->withHeaders(['Accept' => 'application/json'])
        ->post(route('applications.store', $job), billingApplicationPayload())
        ->assertCreated();

    $late = User::factory()->create();
    $this->actingAs($late)->get(route('applications.create', $job))
        ->assertRedirect(route('jobs.show', $job));
    $this->actingAs($late)->withHeaders(['Accept' => 'application/json'])
        ->post(route('applications.store', $job), billingApplicationPayload())
        ->assertJsonValidationErrors('job');

    expect(ApplicationForm::withoutGlobalScopes()->where('job_id', $job->id)->count())->toBe(1);
});

function billingApplicationPayload(): array
{
    return [
        'profile_image' => UploadedFile::fake()->createWithContent('photo.png', file_get_contents(base_path('tests/Fixtures/applications/profile.png'))),
        'first_name' => 'Alice',
        'last_name' => 'Applicant',
        'email' => 'alice@example.test',
        'phone' => '+2348012345678',
        'country_code' => 'NG',
        'country' => 'Nigeria',
        'state' => 'Lagos',
        'local_government_area' => 'Ikeja',
        'identification_type' => ApplicationDocumentType::NationalIdentityCard->value,
        'identification_document' => UploadedFile::fake()->create('identity.pdf', 10, 'application/pdf'),
        'identity_issuing_country_code' => 'NG',
        'resume' => UploadedFile::fake()->create('resume.pdf', 10, 'application/pdf'),
        'confirm' => '1',
    ];
}
