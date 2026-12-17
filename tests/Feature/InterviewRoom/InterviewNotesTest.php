<?php

use App\Enums\InterviewPlatform;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\Interview;
use App\Models\InterviewNote;
use App\Models\InterviewPanelist;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

function saveNote($user, $interview, mixed $body): TestResponse
{
    return test()->actingAs($user)->putJson(route('organisations.interviews.notes.update', $interview), ['body' => $body]);
}

function readNote($user, $interview): TestResponse
{
    return test()->actingAs($user)->getJson(route('organisations.interviews.notes.show', $interview));
}

/** A room interview with the owner as host and a named Interviewer on the panel. */
function notesRoom(): array
{
    [$owner, $applicant, $application, $interview] = roomPage();
    $interviewer = roomPageMember($application, OrganizationRole::Interviewer);
    test()->actingAs($owner)->post(route('organisations.interviews.panelists.store', $interview), [
        'user_id' => $interviewer->id, 'role' => 'interviewer',
    ])->assertSessionHasNoErrors();

    return [$owner, $interviewer, $applicant, $application, $interview];
}

test('each panelist keeps private notes, encrypted, that nobody else on the panel can read', function () {
    [$owner, $interviewer, , , $interview] = notesRoom();

    $saved = saveNote($interviewer, $interview, 'Strong systems thinking.')->assertOk();
    expect($saved->json('note.body'))->toBe('Strong systems thinking.')
        ->and($saved->headers->get('Cache-Control'))->toContain('no-store');

    readNote($interviewer, $interview)->assertOk()->assertJsonPath('note.body', 'Strong systems thinking.');

    // The host (and any moderator) has their own, separate notes.
    readNote($owner, $interview)->assertOk()->assertJsonPath('note.body', '');
    saveNote($owner, $interview, 'Ask about attribution.')->assertOk();
    readNote($interviewer, $interview)->assertJsonPath('note.body', 'Strong systems thinking.');

    // Saving again replaces the note; there is one note per person per interview.
    saveNote($interviewer, $interview, 'Updated.')->assertOk();
    expect(InterviewNote::withoutGlobalScopes()->count())->toBe(2);

    // Encrypted at rest.
    expect(DB::table('interview_notes')->pluck('body')->implode(' '))->not->toContain('Updated')->not->toContain('attribution');

    // Clearing a note is allowed.
    saveNote($interviewer, $interview, '')->assertOk()->assertJsonPath('note.body', '');
});

test('notes can be written before, during and after the interview', function () {
    [, $interviewer, , , $interview] = notesRoom();

    saveNote($interviewer, $interview, 'Before.')->assertOk();
    $this->travelTo($interview->end_at->addDays(2));
    saveNote($interviewer, $interview, 'After.')->assertOk();
    readNote($interviewer, $interview)->assertJsonPath('note.body', 'After.');
});

test('the candidate and anyone off the panel never reach the notes', function () {
    [$owner, $interviewer, $applicant, $application, $interview] = notesRoom();
    saveNote($interviewer, $interview, 'Private assessment.')->assertOk();

    // The candidate: refused, and nothing in their room page or chat carries notes.
    readNote($applicant, $interview)->assertForbidden();
    saveNote($applicant, $interview, 'x')->assertForbidden();

    // An unnamed Recruiter who can see the candidate, and an Interviewer not on this panel.
    $recruiter = roomPageMember($application, OrganizationRole::Recruiter);
    readNote($recruiter, $interview)->assertForbidden();
    $unnamed = roomPageMember($application, OrganizationRole::Interviewer);
    readNote($unnamed, $interview)->assertForbidden();

    // Another organization's owner does not learn the interview exists.
    [, $otherOwner] = organizationWithOwner(OrganizationPlan::Pro);
    readNote($otherOwner, $interview)->assertNotFound();
    saveNote($otherOwner, $interview, 'x')->assertNotFound();

    // A panelist taken off the panel loses access to the notes too.
    InterviewPanelist::withoutGlobalScopes()->where('user_id', $interviewer->id)->update(['removed_at' => now()]);
    readNote($interviewer, $interview)->assertForbidden();

    expect(InterviewNote::withoutGlobalScopes()->where('user_id', $interviewer->id)->sole()->body)->toBe('Private assessment.');
});

test('interviews without the Marthire room have no room notes', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Pro);
    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload([
        'platform' => InterviewPlatform::GoogleMeet->value, 'meeting_link' => 'https://meet.google.com/abc-defg-hij',
    ]))->assertSessionHasNoErrors();
    $interview = Interview::withoutGlobalScopes()->sole();

    readNote($owner, $interview)->assertNotFound();
});

test('on a plan without the room, existing notes stay readable but cannot be changed', function () {
    [, $interviewer, , $application, $interview] = notesRoom();
    saveNote($interviewer, $interview, 'Kept.')->assertOk();

    $application->organization->forceFill(['plan' => OrganizationPlan::Free])->save();

    readNote($interviewer, $interview)->assertOk()->assertJsonPath('note.body', 'Kept.');
    saveNote($interviewer, $interview, 'Changed.')->assertStatus(402);
});

test('notes must be plain text of a sensible length', function (mixed $body) {
    [, $interviewer, , , $interview] = notesRoom();

    saveNote($interviewer, $interview, $body)->assertUnprocessable()->assertJsonValidationErrors('body');
})->with([
    'too long' => [str_repeat('a', 20001)],
    'control characters' => ["Hello\x07"],
    'not text' => [['an', 'array']],
]);

test('the workspace shows each panelist only their own notes', function () {
    [$owner, $interviewer, , $application, $interview] = notesRoom();
    saveNote($interviewer, $interview, 'Strong <b>systems</b> thinking.')->assertOk();

    $this->actingAs($interviewer)->get(route('organisations.candidates.show', $application))->assertOk()
        ->assertSee('Your private notes')
        // Escaped, never rendered as HTML.
        ->assertSee('Strong &lt;b&gt;systems&lt;/b&gt; thinking.', false);

    $this->actingAs($owner)->get(route('organisations.candidates.show', $application))->assertOk()
        ->assertDontSee('Strong');
});

test('notes that are not valid UTF-8 are refused', function () {
    [, $interviewer, , , $interview] = notesRoom();

    $this->actingAs($interviewer)->put(route('organisations.interviews.notes.update', $interview), ['body' => "Bad \xFF bytes"], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('body');
});
