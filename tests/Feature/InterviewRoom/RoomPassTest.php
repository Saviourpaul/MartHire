<?php

use App\Enums\InterviewParticipantKind;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\ActivityLog;
use App\Models\Interview;
use App\Models\InterviewPanelist;
use App\Models\InterviewParticipant;
use App\Models\JobPostMember;
use App\Models\User;
use App\Services\VideoRoom\RoomGrant;
use App\Services\VideoRoom\VideoRoomProvider;
use App\Support\OrganizationContext;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

/** A Pro room interview (10:00–11:00 Lagos, three days out) and its people. */
function passInterview(): array
{
    [$owner, $applicant, $application] = roomPlatformApplication(OrganizationPlan::Pro);
    test()->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload())->assertSessionHasNoErrors();

    return [$owner, $applicant, $application, Interview::withoutGlobalScopes()->sole()];
}

function passMember($application, OrganizationRole $role, bool $onJob = true): User
{
    $user = addOrganizationMember($application->organization, $role)->user;

    if ($onJob) {
        app(OrganizationContext::class)->runInOrganization($application->organization, fn () => JobPostMember::create([
            'organization_id' => $application->organization_id, 'job_id' => $application->job_id, 'user_id' => $user->id,
        ]));
    }

    return $user;
}

function employerPass(User $user, Interview $interview, ?int $version = null)
{
    return test()->actingAs($user)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => $version ?? $interview->version]);
}

function candidatePass(User $user, Interview $interview, ?int $version = null)
{
    return test()->actingAs($user)->postJson(route('interviews.room.pass', $interview), ['version' => $version ?? $interview->version]);
}

/** The last grant the fake video provider issued. */
function lastGrant(): RoomGrant
{
    return collect(app(VideoRoomProvider::class)->tokens)->last()['grant'];
}

test('the host gets a short-lived, uncached room pass inside the join window', function () {
    [$owner, , , $interview] = passInterview();
    $this->travelTo($interview->start_at->subMinutes(10));

    $response = employerPass($owner, $interview)->assertOk()
        ->assertJsonStructure(['url', 'token', 'identity', 'expires_at', 'session', 'consent_required']);

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->json('identity'))->toMatch('/^p_[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and($response->json('url'))->toBe('wss://fake.livekit.test')
        ->and($response->json('consent_required'))->toBe([]);

    $grant = lastGrant();
    expect($grant->roomAdmin)->toBeFalse()
        ->and($grant->canPublish)->toBeTrue()
        // Ten minutes at most: LiveKit revokes a removed person's pass for ten minutes, and refreshes passes for people already connected.
        ->and($grant->ttlSeconds)->toBe(10 * 60)
        ->and($grant->attributes)->toBe(['kind' => 'panelist', 'role' => 'host']);

    $participant = InterviewParticipant::withoutGlobalScopes()->sole();
    expect($participant->user_id)->toBe($owner->id)->and($participant->kind)->toBe(InterviewParticipantKind::Panelist);
    // The pass itself is never stored.
    expect(json_encode(InterviewParticipant::withoutGlobalScopes()->get()->toArray()))->not->toContain($response->json('token'));
});

test('a pass never outlives the join window', function () {
    [$owner, , , $interview] = passInterview();
    $this->travelTo($interview->end_at->addMinutes(25));

    employerPass($owner, $interview)->assertOk();

    expect(lastGrant()->ttlSeconds)->toBe(5 * 60);
});

test('the candidate gets a candidate pass through their own route', function () {
    [, $applicant, $application, $interview] = passInterview();
    $this->travelTo($interview->start_at);

    $response = candidatePass($applicant, $interview)->assertOk();

    expect($response->json('identity'))->toStartWith('c_')
        ->and(lastGrant()->name)->toBe(trim($application->first_name.' '.$application->last_name))
        ->and(lastGrant()->roomAdmin)->toBeFalse()
        ->and(lastGrant()->attributes)->toBe(['kind' => 'candidate']);
});

test('Owners and HR Managers may join unnamed as audited moderators', function () {
    [, , $application, $interview] = passInterview();
    $hr = passMember($application, OrganizationRole::HrManager, onJob: false);
    $this->travelTo($interview->start_at);

    $response = employerPass($hr, $interview)->assertOk();

    expect($response->json('identity'))->toStartWith('m_')
        ->and(lastGrant()->roomAdmin)->toBeTrue()
        ->and(lastGrant()->name)->toEndWith('(moderator)')
        ->and(ActivityLog::withoutGlobalScopes()->get()->pluck('payload.action'))->toContain('interview_moderator_joined');
});

test('named panelists may join; seeing the candidate is not enough', function () {
    [$owner, , $application, $interview] = passInterview();
    $named = passMember($application, OrganizationRole::Interviewer);
    $recruiter = passMember($application, OrganizationRole::Recruiter);
    $this->actingAs($owner)->post(route('organisations.interviews.panelists.store', $interview), ['user_id' => $named->id, 'role' => 'interviewer'])
        ->assertSessionHasNoErrors();
    $this->travelTo($interview->start_at);

    employerPass($named, $interview)->assertOk();
    expect(lastGrant()->attributes)->toBe(['kind' => 'panelist', 'role' => 'interviewer']);

    employerPass($recruiter, $interview)->assertForbidden();
});

test('a removed panelist is refused at once', function () {
    [$owner, , $application, $interview] = passInterview();
    $named = passMember($application, OrganizationRole::Interviewer);
    $this->actingAs($owner)->post(route('organisations.interviews.panelists.store', $interview), ['user_id' => $named->id, 'role' => 'interviewer']);
    $this->actingAs($owner)->delete(route('organisations.interviews.panelists.destroy', InterviewPanelist::withoutGlobalScopes()->where('user_id', $named->id)->sole()));
    $this->travelTo($interview->start_at);

    employerPass($named, $interview)->assertForbidden();
});

test('nobody gets a pass outside the join window', function () {
    [$owner, $applicant, , $interview] = passInterview();

    $this->travelTo($interview->start_at->subMinutes(16));
    employerPass($owner, $interview)->assertStatus(409);
    candidatePass($applicant, $interview)->assertStatus(409);

    $this->travelTo($interview->end_at->addMinutes(31));
    employerPass($owner, $interview)->assertStatus(409);

    expect(app(VideoRoomProvider::class)->tokens)->toBe([]);
});

test('an old version or a cancelled interview is gone', function () {
    [$owner, $applicant, , $interview] = passInterview();
    $this->travelTo($interview->start_at);

    employerPass($owner, $interview, version: 2)->assertStatus(410);
    candidatePass($applicant, $interview, version: 2)->assertStatus(410);

    $this->actingAs($owner)->post(route('organisations.interviews.cancel', $interview), ['version' => 1])->assertSessionHasNoErrors();
    employerPass($owner, $interview->fresh())->assertStatus(410);
});

test('an organization that left Starter and Pro cannot open the room', function () {
    [$owner, , $application, $interview] = passInterview();
    $application->organization->forceFill(['plan' => OrganizationPlan::Free])->save();
    $this->travelTo($interview->start_at);

    employerPass($owner, $interview)->assertStatus(402);
});

test('wrong people and wrong interviews are refused', function () {
    [$owner, $applicant, $application, $interview] = passInterview();
    $this->travelTo($interview->start_at);

    // Another organization's owner does not learn the interview exists.
    [, $stranger] = organizationWithOwner(OrganizationPlan::Pro);
    employerPass($stranger, $interview)->assertNotFound();

    // Another applicant, and an employer on the candidate route.
    candidatePass(User::factory()->create(), $interview)->assertForbidden();
    candidatePass($owner, $interview)->assertForbidden();
    // The candidate on the employer route.
    $this->actingAs($applicant)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => 1])->assertForbidden();

    // An external-platform interview has no room.
    $interview->forceFill(['platform' => 'zoom', 'meeting_link' => 'https://zoom.example.com/j/1'])->save();
    employerPass($owner, $interview)->assertNotFound();
});

test('room passes are rate limited per person', function () {
    [$owner, , , $interview] = passInterview();
    $this->travelTo($interview->start_at);

    foreach (range(1, (int) config('rate_limiting.limits.room_pass.user.max')) as $attempt) {
        employerPass($owner, $interview)->assertOk();
    }

    employerPass($owner, $interview)->assertStatus(429);
});

test('a pass lasts at most ten minutes, even in a long interview', function () {
    [$owner, , , $interview] = passInterview();
    $interview->forceFill(['end_at' => $interview->start_at->addHours(4)])->save();
    $this->travelTo($interview->start_at);

    employerPass($owner, $interview)->assertOk();

    expect(lastGrant()->ttlSeconds)->toBe(10 * 60);
});
