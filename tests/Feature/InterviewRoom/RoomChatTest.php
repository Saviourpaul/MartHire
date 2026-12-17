<?php

use App\Enums\InterviewStatus;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\InterviewRoomMessage;
use App\Services\VideoRoom\FakeVideoRoomProvider;
use App\Services\VideoRoom\VideoRoomProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

function chatAsPanel($user, $interview, array $body): TestResponse
{
    return test()->actingAs($user)->postJson(route('organisations.interviews.room.chat.store', $interview), $body + ['version' => $interview->version]);
}

function chatAsCandidate($user, $interview, array $body): TestResponse
{
    return test()->actingAs($user)->postJson(route('interviews.room.chat.store', $interview), $body + ['version' => $interview->version]);
}

/** A room interview inside its window, with the host and the candidate already holding passes. */
function chatRoom(): array
{
    [$owner, $applicant, $application, $interview] = roomPage();
    test()->travelTo($interview->start_at->subMinutes(5));
    test()->actingAs($owner)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();
    test()->actingAs($applicant)->postJson(route('interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();

    return [$owner, $applicant, $application, $interview->fresh()];
}

test('a message is checked, saved encrypted and broadcast by the server to the room', function () {
    [$owner, , , $interview] = chatRoom();
    $fake = app(VideoRoomProvider::class);

    $response = chatAsPanel($owner, $interview, ['body' => '  Welcome, we will start in a minute.  '])->assertCreated();

    expect($response->json('message.body'))->toBe('Welcome, we will start in a minute.')
        ->and($response->json('message.mine'))->toBeTrue()
        ->and($response->json('message.name'))->toBe(trim($owner->first_name.' '.$owner->last_name))
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');

    // Encrypted at rest.
    $raw = DB::table('interview_room_messages')->value('body');
    expect($raw)->not->toContain('Welcome');

    // Broadcast once, by the server, to this interview's room only, without user ids or emails.
    expect($fake)->toBeInstanceOf(FakeVideoRoomProvider::class)
        ->and($fake->data)->toHaveCount(1)
        ->and($fake->data[0]['topic'])->toBe('marthire.chat')
        ->and($fake->data[0]['room'])->toBe($interview->sessions()->sole()->livekit_room);
    $payload = json_decode($fake->data[0]['data'], true);
    expect($payload)->toHaveKeys(['id', 'name', 'kind', 'body', 'sent_at'])
        ->and($payload)->not->toHaveKeys(['user_id', 'email', 'mine'])
        ->and($fake->data[0]['data'])->not->toContain($owner->email);
});

test('the candidate and the panel read the same conversation, each seeing which lines are theirs', function () {
    [$owner, $applicant, $application, $interview] = chatRoom();

    chatAsPanel($owner, $interview, ['body' => 'Welcome.'])->assertCreated();
    chatAsCandidate($applicant, $interview, ['body' => 'Portfolio: <script>alert(1)</script>'])->assertCreated()
        ->assertJsonPath('message.name', trim($application->first_name.' '.$application->last_name))
        ->assertJsonPath('message.kind', 'candidate');

    $asCandidate = $this->actingAs($applicant)->getJson(route('interviews.room.chat.index', [$interview, 'version' => $interview->version]))->assertOk();
    expect($asCandidate->json('messages.*.body'))->toBe(['Welcome.', 'Portfolio: <script>alert(1)</script>'])
        ->and($asCandidate->json('messages.*.mine'))->toBe([false, true])
        ->and($asCandidate->headers->get('Cache-Control'))->toContain('no-store')
        // No internal ids or emails go to the browser.
        ->and($asCandidate->getContent())->not->toContain($owner->email)
        ->and($asCandidate->json('messages.0'))->not->toHaveKeys(['user_id', 'identity']);

    $asPanel = $this->actingAs($owner)->getJson(route('organisations.interviews.room.chat.index', $interview))->assertOk();
    expect($asPanel->json('messages.*.mine'))->toBe([true, false]);
});

test('only people who joined this room, inside its window, may chat', function () {
    [$owner, $applicant, $application, $interview] = roomPage();

    // Before the window.
    chatAsPanel($owner, $interview, ['body' => 'Too early'])->assertStatus(409);

    $this->travelTo($interview->start_at->subMinutes(5));

    // Inside the window, but without a room pass yet: not in the room.
    chatAsPanel($owner, $interview, ['body' => 'Not joined'])->assertForbidden();
    chatAsCandidate($applicant, $interview, ['body' => 'Not joined'])->assertForbidden();

    // An unnamed Recruiter who can see the candidate, another organization's owner, wrong routes.
    $recruiter = roomPageMember($application, OrganizationRole::Recruiter);
    chatAsPanel($recruiter, $interview, ['body' => 'Hi'])->assertForbidden();
    [, $otherOwner] = organizationWithOwner(OrganizationPlan::Pro);
    chatAsPanel($otherOwner, $interview, ['body' => 'Hi'])->assertNotFound();
    $this->actingAs($applicant)->postJson(route('organisations.interviews.room.chat.store', $interview), ['body' => 'Hi', 'version' => $interview->version])->assertForbidden();
    $this->actingAs($owner)->postJson(route('interviews.room.chat.store', $interview), ['body' => 'Hi', 'version' => $interview->version])->assertForbidden();
    $this->actingAs($otherOwner)->getJson(route('organisations.interviews.room.chat.index', $interview))->assertNotFound();

    // A stale version (an old invitation) and a cancelled interview.
    $this->actingAs($owner)->postJson(route('organisations.interviews.room.pass', $interview), ['version' => $interview->version])->assertOk();
    chatAsPanel($owner, $interview, ['body' => 'Hi', 'version' => $interview->version + 1])->assertStatus(410);
    $interview->forceFill(['status' => InterviewStatus::Cancelled])->save();
    chatAsPanel($owner, $interview, ['body' => 'Hi'])->assertStatus(410);

    expect(InterviewRoomMessage::withoutGlobalScopes()->count())->toBe(0);
});

test('a removed participant can no longer chat or read the chat', function () {
    [$owner, $applicant, , $interview] = chatRoom();
    $interview->sessions()->sole()->participants()->where('kind', 'candidate')->update(['removed_at' => now()]);

    chatAsCandidate($applicant, $interview, ['body' => 'Still here?'])->assertForbidden();
    $this->actingAs($applicant)->getJson(route('interviews.room.chat.index', [$interview, 'version' => $interview->version]))->assertForbidden();
});

test('messages must be plain, non-empty text of a sensible length', function (mixed $body) {
    [$owner, , , $interview] = chatRoom();

    chatAsPanel($owner, $interview, ['body' => $body])->assertUnprocessable()->assertJsonValidationErrors('body');
    expect(InterviewRoomMessage::withoutGlobalScopes()->count())->toBe(0);
})->with([
    'missing' => [null],
    'blank' => ['    '],
    'too long' => [str_repeat('a', 1001)],
    'control characters' => ["Hello\x00world"],
    'not text' => [['an', 'array']],
]);

test('chat is rate limited per person', function () {
    [$owner, , , $interview] = chatRoom();

    foreach (range(1, 20) as $n) {
        chatAsPanel($owner, $interview, ['body' => "Message {$n}"])->assertCreated();
    }

    chatAsPanel($owner, $interview, ['body' => 'One too many'])->assertTooManyRequests();
});

test('a message is kept even when the live broadcast fails', function () {
    [$owner, , , $interview] = chatRoom();
    app(VideoRoomProvider::class)->failSendData = true;

    chatAsPanel($owner, $interview, ['body' => 'Saved anyway'])->assertCreated();

    expect(InterviewRoomMessage::withoutGlobalScopes()->sole()->body)->toBe('Saved anyway');
});

test('room passes no longer let browsers publish data, so chat can only come from the server', function () {
    chatRoom();

    foreach (app(VideoRoomProvider::class)->tokens as $token) {
        expect($token['grant']->canPublishData)->toBeFalse();
    }
});

test('a message that is not valid UTF-8 is refused before it can break the chat for everyone', function () {
    [$owner, , , $interview] = chatRoom();

    $this->actingAs($owner)->post(route('organisations.interviews.room.chat.store', $interview), [
        'version' => $interview->version, 'body' => "Hi \xC3\x28 there",
    ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('body');

    expect(InterviewRoomMessage::withoutGlobalScopes()->count())->toBe(0);
    $this->actingAs($owner)->getJson(route('organisations.interviews.room.chat.index', $interview))->assertOk();
});
