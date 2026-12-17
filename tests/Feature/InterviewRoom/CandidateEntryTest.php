<?php

use App\Enums\OrganizationPlan;
use App\Models\CandidateMessage;
use App\Models\Interview;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

/** A Pro room interview (10:00–11:00 Lagos, three days out), its people and the invitation's link. */
function entryInterview(): array
{
    [$owner, $applicant, $application] = roomPlatformApplication(OrganizationPlan::Pro);
    test()->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload())->assertSessionHasNoErrors();
    auth()->logout();

    return [$owner, $applicant, $application, Interview::withoutGlobalScopes()->sole(), roomLinkIn(CandidateMessage::withoutGlobalScopes()->sole()->rendered_body)];
}

test('the invitation link expires 30 minutes after the interview ends', function () {
    [, , , $interview, $link] = entryInterview();

    parse_str(parse_url($link, PHP_URL_QUERY), $query);

    expect((int) $query['expires'])->toBe($interview->end_at->addMinutes(30)->getTimestamp());
});

test('a signed-out candidate signs in and comes back to the room', function () {
    [, $applicant, , , $link] = entryInterview();

    $this->get($link)->assertRedirect(route('login'));

    $location = $this->post(route('login'), ['email' => $applicant->email, 'password' => 'password'])
        ->assertRedirect()->headers->get('Location');

    // The same signed link, whatever the order of its query parameters.
    parse_str(parse_url($location, PHP_URL_QUERY), $back);
    parse_str(parse_url($link, PHP_URL_QUERY), $sent);
    expect(parse_url($location, PHP_URL_PATH))->toBe(parse_url($link, PHP_URL_PATH))
        ->and($back)->toEqualCanonicalizing($sent);
});

test('before the window the candidate sees when the room opens', function () {
    [, $applicant, $application, $interview, $link] = entryInterview();
    $this->travelTo($interview->start_at->subHour());

    $response = $this->actingAs($applicant)->get($link)->assertOk()
        ->assertSee($application->job->title)
        ->assertSee(__('Your interview room opens at :time', ['time' => '09:45']))
        ->assertDontSee(__('Your interview room is open'));

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('inside the window the candidate sees the room is open', function () {
    [, $applicant, , $interview, $link] = entryInterview();
    $this->travelTo($interview->start_at->subMinutes(10));

    $this->actingAs($applicant)->get($link)->assertOk()
        ->assertSee(__('Your interview room is open'))
        ->assertSee(route('interviews.room.pass', $interview), false);
});

test('only the candidate can use the candidate link', function () {
    [$owner, , , $interview, $link] = entryInterview();
    $this->travelTo($interview->start_at);

    $this->actingAs(User::factory()->create())->get($link)->assertForbidden();
    $this->actingAs($owner)->get($link)->assertForbidden();
});

test('a tampered, expired or outdated link does not open the room', function () {
    [$owner, $applicant, , $interview, $link] = entryInterview();

    $this->actingAs($applicant)->get(str_replace('version=1', 'version=2', $link))->assertForbidden();

    // Expired signed links answer "gone", as everywhere else in the app.
    $this->travelTo($interview->end_at->addMinutes(31));
    $this->actingAs($applicant)->get($link)->assertGone();
    $this->travelBack();

    $this->actingAs($owner)->post(route('organisations.interviews.cancel', $interview), ['version' => 1])->assertSessionHasNoErrors();
    $this->actingAs($applicant)->get($link)->assertGone();
});

test('the room link stops working when the organization leaves Starter and Pro', function () {
    [, $applicant, $application, $interview, $link] = entryInterview();
    $application->organization->forceFill(['plan' => OrganizationPlan::Free])->save();
    $this->travelTo($interview->start_at);

    $this->actingAs($applicant)->get($link)->assertStatus(402);
});
