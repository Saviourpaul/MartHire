<?php

use App\Models\InterviewNote;
use App\Models\InterviewRoomMessage;
use App\Services\AccountDataPurgeService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

/** An interview whose host and candidate have chatted and whose host has written a note. */
function roomWithChatAndNote(): array
{
    [$owner, $applicant, $application, $interview] = roomPage();
    test()->travelTo($interview->start_at->subMinutes(5));
    test()->actingAs($owner)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();
    test()->actingAs($applicant)->postJson(route('interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();
    test()->actingAs($owner)->postJson(route('organisations.interviews.room.chat.store', $interview), ['version' => $interview->version, 'body' => 'Welcome'])->assertCreated();
    test()->actingAs($applicant)->postJson(route('interviews.room.chat.store', $interview), ['version' => $interview->version, 'body' => 'Thank you'])->assertCreated();
    test()->actingAs($owner)->putJson(route('organisations.interviews.notes.update', $interview), ['body' => 'Strong answers'])->assertOk();

    return [$owner, $applicant, $application, $interview];
}

test('room chat is deleted 90 days after it was sent, and not before', function () {
    roomWithChatAndNote();

    $this->travel(89)->days();
    $this->artisan('model:prune', ['--model' => [InterviewRoomMessage::class]])->assertSuccessful();
    expect(InterviewRoomMessage::withoutGlobalScopes()->count())->toBe(2);

    $this->travel(2)->days();
    $this->artisan('model:prune', ['--model' => [InterviewRoomMessage::class]])->assertSuccessful();
    expect(InterviewRoomMessage::withoutGlobalScopes()->count())->toBe(0)
        // Private notes follow the application record, not the 90-day chat rule.
        ->and(InterviewNote::withoutGlobalScopes()->count())->toBe(1);
});

test('chat deletion runs every day', function () {
    $events = collect(app(Schedule::class)->events())->map(fn ($event) => $event->command ?? '');

    expect($events->first(fn (string $command) => str_contains($command, 'model:prune') && str_contains($command, 'InterviewRoomMessage')))->not->toBeNull();
});

test('permanently deleting the candidate removes the interview chat and the panel notes', function () {
    [, $applicant] = roomWithChatAndNote();

    app(AccountDataPurgeService::class)->permanentlyDeleteWithinTransaction($applicant, null, 'test');

    expect(InterviewRoomMessage::withoutGlobalScopes()->count())->toBe(0)
        ->and(InterviewNote::withoutGlobalScopes()->count())->toBe(0);
});

test('the privacy policy explains the interview room and where its data is kept', function () {
    $this->get(route('privacy-policy'))->assertOk()
        ->assertSee(__('Video interviews'))
        ->assertSee('LiveKit')
        ->assertSee(__('European Union (Frankfurt)'))
        ->assertSee(__('Interviews are not recorded'))
        ->assertSee(__('90 days'))
        ->assertSee('datetime="2026-12-18"', false);

    // The Terms keep their own date.
    $this->get(route('terms-of-service'))->assertOk()->assertSee('datetime="2026-11-28"', false);
});
