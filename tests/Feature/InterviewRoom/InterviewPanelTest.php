<?php

use App\Enums\InterviewPanelRole;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\ActivityLog;
use App\Models\Interview;
use App\Models\InterviewPanelist;
use App\Models\JobPostMember;
use App\Models\User;
use App\Support\OrganizationContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

/** A Pro organization with a scheduled room interview, plus the parts tests need. */
function scheduledRoomInterview(): array
{
    [$owner, $applicant, $application] = roomPlatformApplication(OrganizationPlan::Pro);
    test()->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload())->assertSessionHasNoErrors();

    return [$owner, $applicant, $application, Interview::withoutGlobalScopes()->sole()];
}

function memberOnJob($application, OrganizationRole $role, bool $onJob = true): User
{
    $user = addOrganizationMember($application->organization, $role)->user;

    if ($onJob) {
        app(OrganizationContext::class)->runInOrganization($application->organization, fn () => JobPostMember::create([
            'organization_id' => $application->organization_id, 'job_id' => $application->job_id, 'user_id' => $user->id,
        ]));
    }

    return $user;
}

test('the scheduler becomes the host of a room interview', function () {
    [$owner, , , $interview] = scheduledRoomInterview();

    $host = InterviewPanelist::withoutGlobalScopes()->sole();
    expect($host->interview_id)->toBe($interview->id)
        ->and($host->user_id)->toBe($owner->id)
        ->and($host->role)->toBe(InterviewPanelRole::Host);
});

test('external-platform interviews get no panel', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Pro);
    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload([
        'platform' => 'zoom', 'meeting_link' => 'https://zoom.example.com/j/1',
    ]))->assertSessionHasNoErrors();

    expect(InterviewPanelist::withoutGlobalScopes()->count())->toBe(0);
});

test('a manager names and removes a panelist, and both are logged', function () {
    [$owner, , $application, $interview] = scheduledRoomInterview();
    $interviewer = memberOnJob($application, OrganizationRole::Interviewer);

    $this->actingAs($owner)->get(route('organisations.candidates.show', $application))->assertOk()
        ->assertSee('Interview panel')->assertSee(trim($interviewer->first_name.' '.$interviewer->last_name));

    $this->actingAs($owner)->post(route('organisations.interviews.panelists.store', $interview), [
        'user_id' => $interviewer->id, 'role' => 'interviewer',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $panelist = InterviewPanelist::withoutGlobalScopes()->where('user_id', $interviewer->id)->sole();
    expect($panelist->role)->toBe(InterviewPanelRole::Interviewer)->and($panelist->isActive())->toBeTrue();

    $this->actingAs($owner)->delete(route('organisations.interviews.panelists.destroy', $panelist))->assertSessionHasNoErrors();
    expect($panelist->fresh()->isActive())->toBeFalse();

    $actions = ActivityLog::withoutGlobalScopes()->where('application_form_id', $application->id)->pluck('payload')->pluck('action');
    expect($actions)->toContain('interview_panelist_added', 'interview_panelist_removed');
});

test('only members who can see the candidate can be named', function () {
    [$owner, , $application, $interview] = scheduledRoomInterview();
    $offJob = memberOnJob($application, OrganizationRole::Interviewer, onJob: false);
    $applicantUser = User::factory()->create();

    foreach ([$offJob, $applicantUser] as $user) {
        $this->actingAs($owner)->post(route('organisations.interviews.panelists.store', $interview), [
            'user_id' => $user->id, 'role' => 'interviewer',
        ])->assertSessionHasErrors('user_id');
    }

    expect(InterviewPanelist::withoutGlobalScopes()->count())->toBe(1);
});

test('members who cannot change the interview cannot change its panel', function () {
    [, , $application, $interview] = scheduledRoomInterview();
    $interviewer = memberOnJob($application, OrganizationRole::Interviewer);
    $other = memberOnJob($application, OrganizationRole::HiringManager);

    $this->actingAs($interviewer)->post(route('organisations.interviews.panelists.store', $interview), [
        'user_id' => $other->id, 'role' => 'observer',
    ])->assertForbidden();
    $this->actingAs($interviewer)->delete(route('organisations.interviews.panelists.destroy', InterviewPanelist::withoutGlobalScopes()->sole()))
        ->assertForbidden();
});

test('the last host cannot be removed', function () {
    [$owner, , , ] = scheduledRoomInterview();

    $this->actingAs($owner)->delete(route('organisations.interviews.panelists.destroy', InterviewPanelist::withoutGlobalScopes()->sole()))
        ->assertSessionHasErrors('panelist');
    expect(InterviewPanelist::withoutGlobalScopes()->sole()->isActive())->toBeTrue();
});

test('owners and HR managers may moderate room interviews; other roles may not', function () {
    [$owner, , $application, $interview] = scheduledRoomInterview();
    $hr = memberOnJob($application, OrganizationRole::HrManager, onJob: false);
    $recruiter = memberOnJob($application, OrganizationRole::Recruiter);

    app(OrganizationContext::class)->runInOrganization($application->organization, function () use ($owner, $hr, $recruiter, $interview) {
        expect(Gate::forUser($owner)->allows('moderate', $interview))->toBeTrue()
            ->and(Gate::forUser($hr)->allows('moderate', $interview))->toBeTrue()
            ->and(Gate::forUser($recruiter)->allows('moderate', $interview))->toBeFalse();
    });
});

test('the panel explains when nobody else can be named', function () {
    [$owner, , $application] = scheduledRoomInterview();

    $this->actingAs($owner)->get(route('organisations.candidates.show', $application))->assertOk()
        ->assertSee('Everyone on this job who can join interviews is already on the panel.')
        ->assertDontSee('Add to panel');
});
