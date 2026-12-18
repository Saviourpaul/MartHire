<?php

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\Organization;
use App\Models\Scopes\OrganizationScope;
use App\Models\User;
use App\Support\OrganizationContext;
use Illuminate\Console\Scheduling\Schedule;

function closeExpiredJob(Organization $organization, User $owner, string $title, string $dueDate, JobStatus $status = JobStatus::Open): Job
{
    return app(OrganizationContext::class)->runInOrganization($organization, fn () => $owner->jobs()->create([
        'organization_id' => $organization->id,
        'title' => $title,
        'description' => '<p>Role description.</p>',
        'company' => 'Expiry Co',
        'category' => 'Engineering',
        'location' => 'Lagos',
        'country_code' => 'NG',
        'employment_type' => 'full_time',
        'workplace_type' => 'onsite',
        'start_date' => today()->subDays(30)->toDateString(),
        'due_date' => $dueDate,
        'status' => $status,
    ]));
}

test('jobs whose deadline has passed are closed and others are left alone', function () {
    [$organization, $owner] = organizationWithOwner();

    $expired = closeExpiredJob($organization, $owner, 'Expired role', today()->subDay()->toDateString());
    $dueToday = closeExpiredJob($organization, $owner, 'Due today', today()->toDateString());
    $future = closeExpiredJob($organization, $owner, 'Future role', today()->addWeek()->toDateString());
    $draft = closeExpiredJob($organization, $owner, 'Expired draft', today()->subDay()->toDateString(), JobStatus::Draft);

    $this->artisan('jobs:close-expired')->assertSuccessful();

    $status = fn (Job $job) => Job::withoutGlobalScope(OrganizationScope::class)->findOrFail($job->id)->status;

    expect($status($expired))->toBe(JobStatus::Closed)
        ->and($status($dueToday))->toBe(JobStatus::Open)
        ->and($status($future))->toBe(JobStatus::Open)
        ->and($status($draft))->toBe(JobStatus::Draft);
});

test('closing expired jobs is scheduled hourly', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'jobs:close-expired'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *');
});
