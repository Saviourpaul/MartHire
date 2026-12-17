<?php

use App\Enums\CandidatePipelineStage;
use App\Enums\InterviewPlatform;
use App\Enums\OrganizationPlan;
use App\Models\ApplicationForm;
use App\Models\CandidateMessage;
use App\Models\Interview;
use App\Models\User;
use App\Support\OrganizationContext;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

test('Starter and Pro organizations schedule a room interview without pasting a link', function (OrganizationPlan $plan) {
    [$owner, , $application] = roomPlatformApplication($plan);

    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload([
        'meeting_link' => 'https://ignored.example.com/should-not-be-stored',
    ]))->assertSessionHasNoErrors();

    $interview = Interview::withoutGlobalScopes()->where('application_form_id', $application->id)->sole();
    $body = CandidateMessage::withoutGlobalScopes()->where('interview_id', $interview->id)->sole()->rendered_body;
    $link = roomLinkIn($body);

    expect($interview->platform)->toBe(InterviewPlatform::Marthire)
        ->and($interview->meeting_link)->toBeNull()
        ->and($interview->usesBuiltInRoom())->toBeTrue()
        ->and($link)->toContain('/interviews/'.$interview->id.'/room', 'version=1', 'signature=', 'expires=')
        ->and($body)->not->toContain('ignored.example.com');
})->with([OrganizationPlan::Starter, OrganizationPlan::Pro]);

test('Free organizations cannot choose the room and keep their other platforms', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Free);

    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload())
        ->assertSessionHasErrors(['platform' => 'The Marthire Interview Room is included in the Starter and Pro plans. Upgrade in Billing, or choose another platform.']);
    expect(Interview::withoutGlobalScopes()->count())->toBe(0);

    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload([
        'platform' => InterviewPlatform::GoogleMeet->value, 'meeting_link' => 'https://meet.example.com/abc',
    ]))->assertSessionHasNoErrors();
    expect(Interview::withoutGlobalScopes()->sole()->meeting_link)->toBe('https://meet.example.com/abc');
});

test('external platforms still require a meeting link', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Starter);

    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload([
        'platform' => InterviewPlatform::Zoom->value,
    ]))->assertSessionHasErrors('meeting_link');
});

test('the scheduling form offers the room by plan', function () {
    $disabledOption = '~<option value="marthire"[^>]*\bdisabled\b~';

    [$freeOwner, , $freeApplication] = roomPlatformApplication(OrganizationPlan::Free);
    $free = $this->actingAs($freeOwner)->get(route('organisations.candidates.show', $freeApplication))->assertOk()
        ->assertSee('The Marthire Interview Room is included in the Starter and Pro plans.');
    expect($free->getContent())->toMatch($disabledOption);

    [$starterOwner, , $starterApplication] = roomPlatformApplication(OrganizationPlan::Starter);
    $starter = $this->actingAs($starterOwner)->get(route('organisations.candidates.show', $starterApplication))->assertOk()
        ->assertSee('Marthire Interview Room')
        ->assertDontSee('The Marthire Interview Room is included in the Starter and Pro plans.');
    expect($starter->getContent())->toContain('<option value="marthire"')->not->toMatch($disabledOption);
});

test('the room link needs sign-in, a valid signature and the current version', function () {
    [$owner, $applicant, $application] = roomPlatformApplication(OrganizationPlan::Starter);
    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload())->assertSessionHasNoErrors();
    $interview = Interview::withoutGlobalScopes()->sole();
    $link = roomLinkIn(CandidateMessage::withoutGlobalScopes()->sole()->rendered_body);

    auth()->logout();
    $this->get($link)->assertRedirect(route('login'));
    $this->actingAs($applicant)->get(str_replace('version=1', 'version=2', $link))->assertForbidden();

    $this->actingAs($owner)->patch(route('organisations.interviews.update', $interview), roomPlatformPayload([
        '_interview_form' => 'edit-'.$interview->id, 'version' => 1, 'start_time' => '12:00', 'end_time' => '13:00',
    ]))->assertSessionHasNoErrors();
    $newLink = roomLinkIn(CandidateMessage::withoutGlobalScopes()->latest('id')->first()->rendered_body);

    expect($newLink)->toContain('version=2');
    $this->actingAs($applicant)->get($link)->assertGone();
});
