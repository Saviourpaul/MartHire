<?php

use App\Enums\CandidatePipelineStage;
use App\Enums\OrganizationRole;
use App\Models\ApplicationForm;
use App\Models\Organization;
use App\Models\User;
use App\Support\OrganizationContext;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->png = file_get_contents(base_path('tests/Fixtures/applications/profile.png'));
});

function photoAccessApplication(Organization $organization, User $owner, User $applicant): ApplicationForm
{
    return app(OrganizationContext::class)->runInOrganization($organization, function () use ($organization, $owner, $applicant): ApplicationForm {
        $job = $owner->jobs()->create([
            'organization_id' => $organization->id, 'title' => 'Photo Access Engineer',
            'description' => 'A full description of an engineering role.',
            'company' => 'Photo Co', 'location' => 'Nigeria', 'employment_type' => 'full_time',
            'start_date' => now(), 'due_date' => now()->addMonth(),
        ]);

        return ApplicationForm::create([
            'organization_id' => $organization->id, 'job_id' => $job->id, 'user_id' => $applicant->id,
            'reference' => 'APP-PHOTO-'.$applicant->id, 'status' => CandidatePipelineStage::Submitted,
            'submitted_at' => now(), 'first_name' => 'Photo', 'last_name' => 'Candidate',
            'email' => 'photo-candidate@example.test', 'phone' => '+2348012345678',
            'country_code' => 'NG', 'country' => 'Nigeria', 'state' => 'Lagos', 'city' => 'Ikeja',
            'profile_image_path' => 'profile-images/application-photo.png',
        ]);
    });
}

test('an account photo is visible to its owner and admins but not to other users or guests', function () {
    Storage::disk('local')->put('profile-images/own.png', $this->png);
    $applicant = User::factory()->applicant()->create(['profile_image_path' => 'profile-images/own.png']);
    $url = route('profile-photos.user', $applicant);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->applicant()->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();

    $this->actingAs($applicant)->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($this->actingAs($applicant)->get($url)->headers->get('Cache-Control'))->toContain('private');
});

test('teammates can see each other\'s account photos but other organizations cannot', function () {
    [$organization, $owner] = organizationWithOwner();
    $recruiter = addOrganizationMember($organization, OrganizationRole::Recruiter)->user;
    Storage::disk('local')->put('profile-images/recruiter.png', $this->png);
    $recruiter->update(['profile_image_path' => 'profile-images/recruiter.png']);
    [, $outsider] = organizationWithOwner();

    $this->actingAs($owner)->get(route('profile-photos.user', $recruiter))->assertOk();
    $this->actingAs($outsider)->get(route('profile-photos.user', $recruiter))->assertForbidden();
});

test('an application photo is visible to the applicant and the hiring organization only', function () {
    [$organization, $owner] = organizationWithOwner();
    $applicant = User::factory()->applicant()->create();
    $application = photoAccessApplication($organization, $owner, $applicant);
    Storage::disk('local')->put('profile-images/application-photo.png', $this->png);
    [, $otherOwner] = organizationWithOwner();
    $url = route('profile-photos.application', $application);

    $this->actingAs($applicant)->get($url)->assertOk();
    $this->actingAs($owner)->get($url)->assertOk();
    $this->actingAs($otherOwner)->get($url)->assertForbidden();
    $this->actingAs(User::factory()->applicant()->create())->get($url)->assertForbidden();
});

test('legacy public photos are still readable until moved, and the move command privatizes them', function () {
    Storage::disk('public')->put('profile-images/legacy.png', $this->png);
    $applicant = User::factory()->applicant()->create(['profile_image_path' => 'profile-images/legacy.png']);

    $this->actingAs($applicant)->get(route('profile-photos.user', $applicant))->assertOk();

    $this->artisan('media:privatize-profile-photos')->assertSuccessful();

    Storage::disk('public')->assertMissing('profile-images/legacy.png');
    Storage::disk('local')->assertExists('profile-images/legacy.png');
    $this->actingAs($applicant)->get(route('profile-photos.user', $applicant))->assertOk();
});

test('the account avatar URL points at the authorized route, not public storage', function () {
    Storage::disk('local')->put('profile-images/avatar.png', $this->png);
    $applicant = User::factory()->applicant()->create(['profile_image_path' => 'profile-images/avatar.png']);

    expect($applicant->profileImageUrl())->toStartWith(route('profile-photos.user', $applicant).'?v=');
});
