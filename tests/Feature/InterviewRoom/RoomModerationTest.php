<?php

use App\Enums\InterviewSessionStatus;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\ActivityLog;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Services\InterviewRoomPassService;
use App\Services\VideoRoom\VideoRoomProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

/** A room interview inside its window: the owner (host), a named Interviewer and the candidate all hold passes. */
function moderatedRoom(): array
{
    [$owner, $applicant, $application, $interview] = roomPage();
    $interviewer = roomPageMember($application, OrganizationRole::Interviewer);
    test()->actingAs($owner)->post(route('organisations.interviews.panelists.store', $interview), [
        'user_id' => $interviewer->id, 'role' => 'interviewer',
    ])->assertSessionHasNoErrors();
    test()->travelTo($interview->start_at->subMinutes(5));

    foreach ([$owner, $interviewer] as $member) {
        test()->actingAs($member)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();
    }
    test()->actingAs($applicant)->postJson(route('interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();

    return [$owner, $interviewer, $applicant, $application, $interview->fresh()];
}

function identityOf($user): string
{
    return InterviewParticipant::withoutGlobalScopes()->where('user_id', $user->id)->sole()->identity;
}

function endRoom($user, $interview): TestResponse
{
    return test()->actingAs($user)->postJson(route('organisations.interviews.room.end', $interview));
}

function removeFromRoom($user, $interview, mixed $identity): TestResponse
{
    return test()->actingAs($user)->postJson(route('organisations.interviews.room.remove', $interview), ['identity' => $identity]);
}

test('the host ends the interview for everyone: passes are revoked, the room is closed and logged', function () {
    [$owner, $interviewer, $applicant, , $interview] = moderatedRoom();
    $fake = app(VideoRoomProvider::class);
    $session = $interview->sessions()->withoutGlobalScopes()->sole();

    endRoom($owner, $interview)->assertOk()->assertJsonPath('ended', true);

    $session->refresh();
    expect($session->status)->toBe(InterviewSessionStatus::Ended)
        ->and($session->ended_by)->toBe($owner->id)
        ->and($session->end_reason)->toBe('ended_by_host')
        ->and($fake->closed)->toContain($session->livekit_room)
        // Everyone was removed first, which revokes their passes on LiveKit Cloud.
        ->and(collect($fake->removed)->pluck('identity')->sort()->values()->all())
        ->toBe(collect([identityOf($owner), identityOf($interviewer), identityOf($applicant)])->sort()->values()->all())
        ->and(ActivityLog::withoutGlobalScopes()->get()->pluck('payload.action'))->toContain('interview_room_ended');

    // Nobody can come back into this interview version: no new pass, no chat.
    $this->actingAs($applicant)->postJson(route('interviews.room.pass', $interview), ['version' => $interview->version])->assertStatus(410);
    $this->actingAs($owner)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => $interview->version])->assertStatus(410);
    $this->actingAs($applicant)->getJson(route('interviews.room.chat.index', [$interview, 'version' => $interview->version]))->assertStatus(410);
    expect(InterviewParticipant::withoutGlobalScopes()->count())->toBe(3);

    // Ending twice is refused, not repeated.
    endRoom($owner, $interview)->assertStatus(409);
});

test('only the host and moderators may end the interview', function () {
    [$owner, $interviewer, $applicant, $application, $interview] = moderatedRoom();

    endRoom($interviewer, $interview)->assertForbidden();
    $this->actingAs($applicant)->postJson(route('organisations.interviews.room.end', $interview))->assertForbidden();
    $recruiter = roomPageMember($application, OrganizationRole::Recruiter);
    endRoom($recruiter, $interview)->assertForbidden();
    [, $otherOwner] = organizationWithOwner(OrganizationPlan::Pro);
    endRoom($otherOwner, $interview)->assertNotFound();

    expect($interview->sessions()->withoutGlobalScopes()->sole()->status)->toBe(InterviewSessionStatus::Open);

    // An unnamed HR Manager is a moderator and may.
    $hr = roomPageMember($application, OrganizationRole::HrManager);
    endRoom($hr, $interview)->assertOk();
});

test('ending needs an open room', function () {
    [$owner, , , $interview] = roomPage();
    $this->travelTo($interview->start_at->subMinutes(5));

    endRoom($owner, $interview)->assertStatus(409);
});

test('the host removes the candidate: removed, revoked, logged, and kept out', function () {
    [$owner, , $applicant, , $interview] = moderatedRoom();
    $fake = app(VideoRoomProvider::class);
    $identity = identityOf($applicant);

    removeFromRoom($owner, $interview, $identity)->assertOk()->assertJsonPath('removed', true);

    $participant = InterviewParticipant::withoutGlobalScopes()->where('identity', $identity)->sole();
    expect($participant->removed_at)->not->toBeNull()
        ->and($participant->removed_by)->toBe($owner->id)
        ->and(collect($fake->removed)->pluck('identity')->all())->toBe([$identity])
        ->and(ActivityLog::withoutGlobalScopes()->get()->pluck('payload.action'))->toContain('interview_participant_removed');

    // No new pass and no chat for them; everyone else carries on.
    $this->actingAs($applicant)->postJson(route('interviews.room.pass', $interview), ['version' => $interview->version])
        ->assertForbidden()->assertJsonPath('message', __('You were removed from this interview.'));
    $this->actingAs($applicant)->postJson(route('interviews.room.chat.store', $interview), ['version' => $interview->version, 'body' => 'Hello?'])->assertForbidden();
    $this->actingAs($owner)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();
});

test('removal is limited to moderators, to people in this room, and never yourself', function () {
    [$owner, $interviewer, $applicant, $application, $interview] = moderatedRoom();
    $candidate = identityOf($applicant);

    // Not a moderator.
    removeFromRoom($interviewer, $interview, $candidate)->assertForbidden();
    $this->actingAs($applicant)->postJson(route('organisations.interviews.room.remove', $interview), ['identity' => identityOf($interviewer)])->assertForbidden();
    [, $otherOwner] = organizationWithOwner(OrganizationPlan::Pro);
    removeFromRoom($otherOwner, $interview, $candidate)->assertNotFound();

    // Someone in a different interview's room cannot be reached through this one.
    [$otherHost, $otherApplicant, $otherApplication] = roomPlatformApplication(OrganizationPlan::Pro);
    $this->actingAs($otherHost)->post(route('organisations.interviews.store', $otherApplication), roomPlatformPayload())->assertSessionHasNoErrors();
    $otherInterview = Interview::withoutGlobalScopes()->where('application_form_id', $otherApplication->id)->sole();
    $otherInterview->forceFill(['start_at' => $interview->start_at, 'end_at' => $interview->end_at])->save();
    $this->actingAs($otherApplicant)->postJson(route('interviews.room.pass', $otherInterview), ['version' => $otherInterview->version])->assertOk();
    removeFromRoom($owner, $interview, identityOf($otherApplicant))->assertNotFound();

    // Unknown, malformed or your own identity.
    removeFromRoom($owner, $interview, 'c_01HZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
    removeFromRoom($owner, $interview, ['not', 'text'])->assertUnprocessable();
    removeFromRoom($owner, $interview, str_repeat('x', 65))->assertUnprocessable();
    removeFromRoom($owner, $interview, identityOf($owner))->assertUnprocessable()->assertJsonValidationErrors('identity');

    expect(app(VideoRoomProvider::class)->removed)->toBe([])
        ->and(InterviewParticipant::withoutGlobalScopes()->whereNotNull('removed_at')->count())->toBe(0);
});

test('removing someone twice is harmless', function () {
    [$owner, , $applicant, , $interview] = moderatedRoom();
    $identity = identityOf($applicant);

    removeFromRoom($owner, $interview, $identity)->assertOk();
    removeFromRoom($owner, $interview, $identity)->assertOk();

    expect(ActivityLog::withoutGlobalScopes()->get()->pluck('payload.action')->filter(fn ($a) => $a === 'interview_participant_removed'))->toHaveCount(1);
});

test('the panel room shows moderator controls only to the host and moderators', function () {
    [$owner, $interviewer, , , $interview] = moderatedRoom();

    $this->actingAs($owner)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertSee('data-can-moderate', false)
        ->assertSee(route('organisations.interviews.room.end', $interview), false)
        ->assertSee(__('End the interview'));

    $this->actingAs($interviewer)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertDontSee('data-can-moderate', false)
        ->assertDontSee(route('organisations.interviews.room.end', $interview), false)
        ->assertDontSee(__('End the interview'));
});

test('the pass service re-checks under its lock, so a pass cannot race a removal or the end', function () {
    [$owner, , $applicant, , $interview] = moderatedRoom();
    $passes = app(InterviewRoomPassService::class);

    removeFromRoom($owner, $interview, identityOf($applicant))->assertOk();
    expect(fn () => $passes->issue($interview, $applicant))
        ->toThrow(fn (HttpException $e) => expect($e->getStatusCode())->toBe(403));

    endRoom($owner, $interview)->assertOk();
    expect(fn () => $passes->issue($interview->fresh(), $owner))
        ->toThrow(fn (HttpException $e) => expect($e->getStatusCode())->toBe(410));
});

test('the room page explains a removal or an ended interview instead of an error page', function () {
    [$owner, $interviewer, $applicant, $application, $interview] = moderatedRoom();
    removeFromRoom($owner, $interview, identityOf($applicant))->assertOk();

    $this->actingAs($applicant)->get($interview->roomLink())->assertOk()
        ->assertSee(__('You were removed from this interview.'))
        ->assertDontSee('data-interview-room', false)
        ->assertDontSee(__('Join interview'));

    endRoom($owner, $interview)->assertOk();
    $this->actingAs($interviewer)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertSee(__('This interview has ended.'))
        ->assertDontSee('data-interview-room', false);

    // People who were never on the interview still learn nothing.
    $recruiter = roomPageMember($application, OrganizationRole::Recruiter);
    $this->actingAs($recruiter)->get(route('organisations.interviews.room.show', $interview))->assertForbidden();
    [, $otherOwner] = organizationWithOwner(OrganizationPlan::Pro);
    $this->actingAs($otherOwner)->get(route('organisations.interviews.room.show', $interview))->assertNotFound();
});
