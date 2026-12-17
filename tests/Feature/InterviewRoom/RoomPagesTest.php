<?php

use App\Enums\InterviewStatus;
use App\Enums\OrganizationPlan;
use App\Enums\OrganizationRole;
use App\Models\Interview;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

test('the host gets the lobby and room inside the join window, with media allowed on this page only', function () {
    [$owner, , , $interview] = roomPage();
    $this->travelTo($interview->start_at->subMinutes(10));

    $response = $this->actingAs($owner)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertSee('data-interview-room', false)
        ->assertSee(route('organisations.interviews.room.pass', $interview), false)
        ->assertSee(__('Join interview'))
        ->assertSee(__('Join with audio only'))
        ->assertSee('data-panel="people"', false)
        // Phase 1 has no transcription, co-pilot or AI.
        ->assertDontSee('Co-pilot')
        ->assertDontSee('Transcript');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Permissions-Policy'))->toContain('camera=(self)')
        ->and($response->headers->get('Permissions-Policy'))->toContain('microphone=(self)')
        ->and($response->headers->get('Permissions-Policy'))->toContain('display-capture=(self)')
        ->and($response->headers->get('Content-Security-Policy'))->toContain('wss://fake.livekit.test')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("media-src 'self' blob:");

    // Every other page keeps camera and microphone blocked.
    $dashboard = $this->actingAs($owner)->get(route('organisations.dashboard'))->assertOk();
    expect($dashboard->headers->get('Permissions-Policy'))->toContain('camera=()')
        ->and($dashboard->headers->get('Content-Security-Policy'))->not->toContain('livekit');
});

test('before the window the panel sees when the room opens', function () {
    [$owner, , , $interview] = roomPage();
    $this->travelTo($interview->start_at->subHour());

    $this->actingAs($owner)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertSee(__('The room opens at :time', ['time' => '09:45']))
        ->assertDontSee('data-interview-room', false);
});

test('named panelists and unnamed Owners or HR Managers may open the room page', function () {
    [$owner, , $application, $interview] = roomPage();
    $named = roomPageMember($application, OrganizationRole::Interviewer);
    $this->actingAs($owner)->post(route('organisations.interviews.panelists.store', $interview), ['user_id' => $named->id, 'role' => 'interviewer']);
    $hr = roomPageMember($application, OrganizationRole::HrManager);
    $this->travelTo($interview->start_at);

    $this->actingAs($named)->get(route('organisations.interviews.room.show', $interview))->assertOk();
    $this->actingAs($hr)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertSee(__('You are joining as a moderator. Everyone in the room will see that.'));
});

test('everyone else is refused the panel room page', function () {
    [$owner, $applicant, $application, $interview] = roomPage();
    $recruiter = roomPageMember($application, OrganizationRole::Recruiter);
    [, $stranger] = organizationWithOwner(OrganizationPlan::Pro);
    $this->travelTo($interview->start_at);

    $this->actingAs($recruiter)->get(route('organisations.interviews.room.show', $interview))->assertForbidden();
    $this->actingAs($stranger)->get(route('organisations.interviews.room.show', $interview))->assertNotFound();
    $this->actingAs($applicant)->get(route('organisations.interviews.room.show', $interview))->assertForbidden();

    $application->organization->forceFill(['plan' => OrganizationPlan::Free])->save();
    $this->actingAs($owner)->get(route('organisations.interviews.room.show', $interview))->assertStatus(402);
});

test('the candidate gets the lobby and room without the panel-only parts', function () {
    [, $applicant, , $interview, $link] = roomPage();
    $this->travelTo($interview->start_at->subMinutes(5));
    auth()->logout();

    $response = $this->actingAs($applicant)->get($link)->assertOk()
        ->assertSee('data-interview-room', false)
        ->assertSee(route('interviews.room.pass', $interview), false)
        ->assertSee(__('Join interview'))
        ->assertDontSee('data-panel="people"', false)
        ->assertDontSee('Co-pilot')
        ->assertDontSee('Transcript');

    expect($response->headers->get('Permissions-Policy'))->toContain('camera=(self)');
});

test('the candidate workspace links the panel to the room, before and inside the window', function () {
    [$owner, , $application, $interview] = roomPage();
    $roomUrl = route('organisations.interviews.room.show', $interview);

    // Days before the interview the link is already there; the page says when it opens.
    $this->actingAs($owner)->get(route('organisations.candidates.show', $application))->assertOk()
        ->assertSee($roomUrl, false)
        ->assertSee('Open interview room');

    // An unnamed Recruiter may see the candidate but not enter the room, so gets no link.
    $recruiter = roomPageMember($application, OrganizationRole::Recruiter);
    $this->actingAs($recruiter)->get(route('organisations.candidates.show', $application))->assertOk()
        ->assertDontSee($roomUrl, false);

    // A cancelled interview has no room to open.
    $interview->forceFill(['status' => InterviewStatus::Cancelled])->save();
    $this->actingAs($owner)->get(route('organisations.candidates.show', $application))->assertOk()
        ->assertDontSee($roomUrl, false);
});

test('the panel room has chat and private notes; the candidate room has chat only', function () {
    [$owner, $applicant, , $interview, $link] = roomPage();
    $this->travelTo($interview->start_at->subMinutes(5));

    $this->actingAs($owner)->get(route('organisations.interviews.room.show', $interview))->assertOk()
        ->assertSee('data-panel="chat"', false)
        ->assertSee('data-panel="notes"', false)
        ->assertSee(route('organisations.interviews.room.chat.index', $interview), false)
        ->assertSee(route('organisations.interviews.notes.update', $interview), false)
        ->assertSee(__('Only you can see your notes. The candidate never does.'));

    $this->actingAs($applicant)->get($link)->assertOk()
        ->assertSee('data-panel="chat"', false)
        ->assertSee(route('interviews.room.chat.index', $interview), false)
        ->assertSee(__('Everyone in the room can see the chat, and it is saved with the interview.'))
        ->assertDontSee('data-panel="notes"', false)
        ->assertDontSee('/notes', false);
});
