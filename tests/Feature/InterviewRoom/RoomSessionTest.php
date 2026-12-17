<?php

use App\Enums\InterviewParticipantKind;
use App\Enums\InterviewSessionStatus;
use App\Enums\OrganizationPlan;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\InterviewSession;
use App\Services\InterviewRoomSessionService;
use App\Services\VideoRoom\FakeVideoRoomProvider;
use App\Services\VideoRoom\VideoRoomProvider;
use App\Support\OrganizationContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

/** Run `$callback` inside the interview's organization and a transaction, as the join flow will. */
function inRoomContext(Interview $interview, Closure $callback): mixed
{
    return app(OrganizationContext::class)->runInOrganization($interview->organization, fn () => DB::transaction($callback));
}

function scheduleRoomInterview(): array
{
    [$owner, $applicant, $application] = roomPlatformApplication(OrganizationPlan::Starter);
    test()->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload())->assertSessionHasNoErrors();

    return [$owner, $applicant, $application, Interview::withoutGlobalScopes()->sole()];
}

test('the tests run against the fake video provider', function () {
    expect(app(VideoRoomProvider::class))->toBeInstanceOf(FakeVideoRoomProvider::class);
});

test('the first join opens one session per interview version, with an opaque room', function () {
    [, , , $interview] = scheduleRoomInterview();
    $rooms = app(InterviewRoomSessionService::class);

    $first = inRoomContext($interview, fn () => $rooms->openFor($interview));
    $again = inRoomContext($interview, fn () => $rooms->openFor($interview));

    expect($again->id)->toBe($first->id)
        ->and($first->interview_version)->toBe(1)
        ->and($first->status)->toBe(InterviewSessionStatus::Open)
        // A bare ULID: nothing about the organization, candidate or interview.
        ->and($first->livekit_room)->toMatch('/^[0-9A-HJKMNP-TV-Z]{26}$/');

    $fake = app(VideoRoomProvider::class);
    // One host + candidate + co-pilot agent; empty rooms close after the configured timeout.
    expect($fake->rooms[$first->livekit_room])->toBe(['max_participants' => 3, 'empty_timeout' => 600]);
});

test('participants keep one opaque identity per session', function () {
    [$owner, $applicant, , $interview] = scheduleRoomInterview();
    $rooms = app(InterviewRoomSessionService::class);

    [$host, $hostAgain, $candidate] = inRoomContext($interview, function () use ($rooms, $interview, $owner, $applicant) {
        $session = $rooms->openFor($interview);

        return [
            $rooms->participant($session, $owner, InterviewParticipantKind::Panelist),
            $rooms->participant($session, $owner, InterviewParticipantKind::Panelist),
            $rooms->participant($session, $applicant, InterviewParticipantKind::Candidate),
        ];
    });

    expect($hostAgain->id)->toBe($host->id)
        ->and($host->identity)->toMatch('/^p_[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and($candidate->identity)->toMatch('/^c_[0-9A-HJKMNP-TV-Z]{26}$/')
        ->and(InterviewParticipant::withoutGlobalScopes()->count())->toBe(2);
});

test('rescheduling closes the old room and the next join opens a new one', function () {
    [$owner, , $application, $interview] = scheduleRoomInterview();
    $rooms = app(InterviewRoomSessionService::class);
    $old = inRoomContext($interview, fn () => $rooms->openFor($interview));

    $this->actingAs($owner)->patch(route('organisations.interviews.update', $interview), roomPlatformPayload([
        '_interview_form' => 'edit-'.$interview->id, 'version' => 1, 'start_time' => '12:00', 'end_time' => '13:00',
    ]))->assertSessionHasNoErrors();

    $old->refresh();
    expect($old->status)->toBe(InterviewSessionStatus::Ended)
        ->and($old->end_reason)->toBe('rescheduled')
        ->and($old->ended_by)->toBe($owner->id)
        ->and(app(VideoRoomProvider::class)->closed)->toBe([$old->livekit_room]);

    $interview->refresh();
    $new = inRoomContext($interview, fn () => $rooms->openFor($interview));
    expect($new->id)->not->toBe($old->id)->and($new->interview_version)->toBe(2);
});

test('cancelling closes the open room', function () {
    [$owner, , , $interview] = scheduleRoomInterview();
    $session = inRoomContext($interview, fn () => app(InterviewRoomSessionService::class)->openFor($interview));

    $this->actingAs($owner)->post(route('organisations.interviews.cancel', $interview), ['version' => 1])->assertSessionHasNoErrors();

    expect($session->fresh()->status)->toBe(InterviewSessionStatus::Ended)
        ->and($session->fresh()->end_reason)->toBe('cancelled')
        ->and(app(VideoRoomProvider::class)->closed)->toBe([$session->livekit_room]);
});

test('a rolled-back close leaves the room open', function () {
    [$owner, , , $interview] = scheduleRoomInterview();
    $rooms = app(InterviewRoomSessionService::class);
    $session = inRoomContext($interview, fn () => $rooms->openFor($interview));

    try {
        inRoomContext($interview, function () use ($rooms, $interview, $owner) {
            $rooms->close($interview, 'ended', $owner);
            throw new RuntimeException('rollback');
        });
    } catch (RuntimeException) {
    }

    expect($session->fresh()->status)->toBe(InterviewSessionStatus::Open)
        ->and(app(VideoRoomProvider::class)->closed)->toBe([]);
});

test('sessions stay inside their organization', function () {
    [, , , $interview] = scheduleRoomInterview();
    inRoomContext($interview, fn () => app(InterviewRoomSessionService::class)->openFor($interview));
    [$otherOrganization] = organizationWithOwner(OrganizationPlan::Pro);

    app(OrganizationContext::class)->runInOrganization($otherOrganization, function () {
        expect(InterviewSession::query()->count())->toBe(0);
    });
});
