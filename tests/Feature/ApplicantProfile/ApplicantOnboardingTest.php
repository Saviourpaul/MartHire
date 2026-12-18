<?php

use App\Http\Controllers\ApplicantOnboardingController;
use App\Models\User;
use App\Notifications\VerifyEmailCode;
use App\Services\EmailVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

$ajax = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

test('every applicant onboarding step renders with progress and the next step link', function () {
    $user = User::factory()->applicant()->create();
    $steps = ApplicantOnboardingController::STEPS;

    foreach ($steps as $index => $step) {
        $response = $this->actingAs($user)->get(route('applicant.onboarding.show', $step))->assertOk()
            ->assertSee('data-applicant-onboarding', false)
            ->assertSee('aria-valuenow="'.($index + 1).'"', false)
            ->assertSee('aria-valuemax="'.count($steps).'"', false);

        $next = $steps[$index + 1] ?? null;
        $response->assertSee($next ? route('applicant.onboarding.show', $next) : route('client.dashboard'), false);
    }

    $this->get(route('applicant.onboarding.show'))->assertOk()->assertSee('Start with your résumé');
});

test('applicant onboarding is limited to verified applicants and known steps', function () {
    [, $owner] = organizationWithOwner();

    $this->actingAs($owner)->get(route('applicant.onboarding.show'))->assertForbidden();
    $this->actingAs(User::factory()->applicant()->unverified()->create())
        ->get(route('applicant.onboarding.show'))->assertRedirect(route('verification.notice'));
    $this->actingAs(User::factory()->applicant()->create())->get('/onboarding/unknown')->assertNotFound();
    auth()->logout();
    $this->get(route('applicant.onboarding.show'))->assertRedirect(route('login'));
});

test('applicant onboarding steps post to the existing profile endpoints', function () {
    $user = User::factory()->applicant()->create();
    $this->actingAs($user);

    $this->get(route('applicant.onboarding.show', 'resume'))->assertSee(route('profile.resume.store'), false);
    $this->get(route('applicant.onboarding.show', 'personal'))->assertSee(route('profile.update'), false)
        ->assertSee('name="country_code"', false)->assertSee('name="profile_image"', false);
    $this->get(route('applicant.onboarding.show', 'summary'))->assertSee(route('profile.details.update'), false)
        ->assertSee('name="links[linkedin]"', false);
    $this->get(route('applicant.onboarding.show', 'skills'))->assertSee(route('profile.skills.update'), false);
    $this->get(route('applicant.onboarding.show', 'experience'))->assertSee(route('profile.employments.store'), false);
    $this->get(route('applicant.onboarding.show', 'education'))->assertSee(route('profile.education.store'), false);
    $this->get(route('applicant.onboarding.show', 'preferences'))->assertSee(route('settings.job-preferences.update'), false)
        ->assertSee('name="job_alert_frequency"', false);
});

test('onboarding saves reach the database through the profile endpoints', function () use ($ajax) {
    Storage::fake('local');
    $user = User::factory()->applicant()->create();
    $this->actingAs($user)->withHeaders($ajax);

    $this->post(route('profile.resume.store'), [
        'resume' => UploadedFile::fake()->create('resume.pdf', 120, 'application/pdf'),
    ])->assertOk();
    $this->patch(route('profile.details.update'), [
        'professional_headline' => 'Support lead',
        'about' => 'I help customers succeed.',
        'links' => ['linkedin' => 'https://www.linkedin.com/in/example', 'github' => '', 'website' => ''],
    ])->assertOk();
    $this->patch(route('profile.skills.update'), ['skills' => 'Excel, Customer service, excel'])->assertOk();
    $this->post(route('profile.employments.store'), [
        'company' => 'Acme', 'title' => 'Support lead', 'start_date' => '2022-01-01', 'is_current' => '1',
    ])->assertOk();
    $this->post(route('profile.education.store'), [
        'institution' => 'State University', 'qualification' => 'BSc',
    ])->assertOk();
    $this->patch(route('settings.job-preferences.update'), [
        'version' => 0, 'return_to' => 'profile', 'job_alert_frequency' => 'weekly',
        'profile_visible_to_employers' => '1', 'preferred_workplace' => 'remote', 'preferred_roles' => 'Support lead, Success manager',
    ])->assertOk();

    $profile = $user->fresh()->applicantProfile()->with(['skills', 'links', 'employments', 'educations'])->first();
    expect($profile->resume_original_name)->toBe('resume.pdf')
        ->and($profile->professional_headline)->toBe('Support lead')
        ->and($profile->skills->pluck('name')->all())->toEqualCanonicalizing(['Excel', 'Customer service'])
        ->and($profile->links->pluck('platform')->all())->toBe(['linkedin'])
        ->and($profile->employments)->toHaveCount(1)
        ->and($profile->educations)->toHaveCount(1);

    $this->get(route('applicant.onboarding.show', 'experience'))->assertSee('Acme')->assertSee('Add another job');
    $this->get(route('applicant.onboarding.show', 'done'))->assertSee('Browse jobs');
});

test('onboarding validation errors come back as json for inline display', function () use ($ajax) {
    $user = User::factory()->applicant()->create();

    $this->actingAs($user)->withHeaders($ajax)
        ->patch(route('profile.update'), ['first_name' => '', 'email' => $user->email])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['first_name', 'phone', 'date_of_birth', 'address', 'profile_image', 'country_code']);
});

test('a newly verified applicant lands on onboarding unless they were heading elsewhere', function () {
    Notification::fake();
    $user = User::factory()->applicant()->unverified()->create();
    app(EmailVerificationService::class)->sendCode($user);

    Notification::assertSentTo($user, VerifyEmailCode::class, function (VerifyEmailCode $notification) use ($user) {
        $this->actingAs($user)->post('/verify-email', ['code' => $notification->code])
            ->assertRedirect(route('applicant.onboarding.show', absolute: false));

        return true;
    });

    $other = User::factory()->applicant()->unverified()->create();
    app(EmailVerificationService::class)->sendCode($other);
    Notification::assertSentTo($other, VerifyEmailCode::class, function (VerifyEmailCode $notification) use ($other) {
        $this->actingAs($other)->withSession(['url.intended' => route('jobs.index')])
            ->post('/verify-email', ['code' => $notification->code])
            ->assertRedirect(route('jobs.index'));

        return true;
    });
});

test('the dashboard checklist links to guided setup until the profile is complete', function () {
    $user = User::factory()->applicant()->create();

    $this->actingAs($user)->get(route('client.dashboard'))->assertOk()
        ->assertSee(route('applicant.onboarding.show'), false)
        ->assertSee('Use guided setup');
});
