<?php

use App\Enums\OrganizationPlan;
use App\Services\OrganizationSettingsService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once dirname(__DIR__, 2).'/Support/InterviewRoomHelpers.php';

beforeEach(function () {
    Queue::fake();
    Mail::fake();
});

/** The schedule form's timezone control, from the candidate page. */
function scheduleTimezoneField(string $html): string
{
    preg_match('/<select[^>]*name="timezone".*?<\/select>/s', $html, $match);

    return $match[0] ?? '';
}

test('the interview timezone is a list to choose from, grouped by region with UTC offsets', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Pro);

    $field = scheduleTimezoneField($this->actingAs($owner)->get(route('organisations.candidates.show', $application))->assertOk()->getContent());

    expect($field)->not->toBe('')
        ->toContain('required')
        ->toContain('<optgroup label="Africa">')
        ->toContain('<optgroup label="Europe">')
        ->toContain('value="Africa/Lagos"')
        ->toContain('Lagos (UTC+01:00)')
        ->toContain('value="UTC"')
        ->not->toContain('<datalist');
});

test('with no default set, nothing is preselected and the browser fills in the scheduler\'s own timezone', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Pro);

    $field = scheduleTimezoneField($this->actingAs($owner)->get(route('organisations.candidates.show', $application))->getContent());

    expect($field)->toContain('data-browser-timezone-default')
        ->toContain('<option value="" selected')
        ->not->toMatch('/value="UTC"[^>]*selected/');
});

test('the organization default timezone is preselected', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Pro);
    app(OrganizationSettingsService::class)->forOrganization($application->organization_id)
        ->forceFill(['default_interview_timezone' => 'Africa/Lagos'])->save();

    $field = scheduleTimezoneField($this->actingAs($owner)->get(route('organisations.candidates.show', $application))->getContent());

    expect($field)->toMatch('/value="Africa\/Lagos"[^>]*selected/');
});

test('a timezone that is not in the list is refused', function () {
    [$owner, , $application] = roomPlatformApplication(OrganizationPlan::Pro);

    $this->actingAs($owner)->post(route('organisations.interviews.store', $application), roomPlatformPayload(['timezone' => 'Mars/Olympus']))
        ->assertSessionHasErrors('timezone');
});
