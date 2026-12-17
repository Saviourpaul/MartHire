<?php

use App\Enums\CandidatePipelineStage;
use App\Enums\InterviewPlatform;
use App\Enums\OrganizationPlan;
use App\Models\ApplicationForm;
use App\Models\User;
use App\Support\OrganizationContext;

// Shared by the tests in tests/Feature/InterviewRoom.

/** An organization on `$plan` with one applicant at the Interview stage. */
function roomPlatformApplication(OrganizationPlan $plan): array
{
    [$organization, $owner] = organizationWithOwner($plan);
    $applicant = User::factory()->create();
    $application = app(OrganizationContext::class)->runInOrganization($organization, function () use ($organization, $owner, $applicant) {
        $job = $owner->jobs()->create([
            'organization_id' => $organization->id, 'title' => 'Lead UX/UI Designer',
            'description' => 'A design role with a complete job description.', 'company' => $organization->name,
            'location' => 'Nigeria', 'employment_type' => 'full_time', 'start_date' => now(), 'due_date' => now()->addMonth(),
        ]);

        return ApplicationForm::create([
            'organization_id' => $organization->id, 'job_id' => $job->id, 'user_id' => $applicant->id,
            'reference' => 'ROOM-'.$job->id, 'status' => CandidatePipelineStage::Interview, 'submitted_at' => now(),
            'first_name' => $applicant->first_name, 'last_name' => $applicant->last_name, 'email' => $applicant->email, 'phone' => '+2348031234567',
        ]);
    });

    return [$owner, $applicant, $application];
}

function roomPlatformPayload(array $overrides = []): array
{
    return array_replace([
        '_interview_form' => 'schedule', 'mode' => 'online', 'platform' => InterviewPlatform::Marthire->value,
        'timezone' => 'Africa/Lagos', 'interview_date' => now()->addDays(3)->format('Y-m-d'),
        'start_time' => '10:00', 'end_time' => '11:00', 'contact_name' => 'Hiring Team',
    ], $overrides);
}

/** The signed room link in a rendered invitation. */
function roomLinkIn(string $body): string
{
    expect(preg_match('~https?://[^\s"<]+/interviews/\d+/room\?[^\s"<]+~', $body, $match))->toBe(1);

    return html_entity_decode($match[0]);
}
