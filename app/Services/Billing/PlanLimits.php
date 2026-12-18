<?php

namespace App\Services\Billing;

use App\Enums\JobStatus;
use App\Enums\OrganizationPlan;
use App\Enums\TeamInvitationStatus;
use App\Models\ApplicationForm;
use App\Models\Job;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Scopes\OrganizationScope;
use App\Models\TeamInvitation;
use Illuminate\Validation\ValidationException;

/**
 * The limits of an organization's plan. Limits gate new actions only; nothing
 * already created is hidden or removed when an organization downgrades.
 */
class PlanLimits
{
    public function planFor(Organization $organization): OrganizationPlan
    {
        return $organization->plan instanceof OrganizationPlan
            ? $organization->plan
            : (OrganizationPlan::tryFrom((string) $organization->plan) ?? OrganizationPlan::Free);
    }

    public function allows(Organization $organization, string $feature): bool
    {
        return $this->planFor($organization)->allows($feature);
    }

    /** @return array{members: array{used: int, limit: ?int}, open_jobs: array{used: int, limit: ?int}, applicants_per_job_month: array{limit: ?int}} */
    public function usage(Organization $organization): array
    {
        $plan = $this->planFor($organization);

        return [
            'members' => ['used' => $this->seatsUsed($organization), 'limit' => $plan->limit('members')],
            'open_jobs' => ['used' => $this->openJobs($organization), 'limit' => $plan->limit('open_jobs')],
            'applicants_per_job_month' => ['limit' => $plan->limit('applicants_per_job_month')],
        ];
    }

    /**
     * What the organization uses beyond another plan's limits, e.g. before a downgrade.
     *
     * @return array<string, array{used: int, limit: int}> keyed by members / open_jobs
     */
    public function overLimits(Organization $organization, OrganizationPlan $plan): array
    {
        $over = [];
        foreach (['members' => $this->seatsUsed($organization), 'open_jobs' => $this->openJobs($organization)] as $key => $used) {
            $limit = $plan->limit($key);
            if ($limit !== null && $used > $limit) {
                $over[$key] = ['used' => $used, 'limit' => $limit];
            }
        }

        return $over;
    }

    /** Members and pending invitations both hold a seat. */
    public function assertCanInviteMember(Organization $organization): void
    {
        $limit = $this->planFor($organization)->limit('members');

        if ($limit !== null && $this->seatsUsed($organization) >= $limit) {
            throw ValidationException::withMessages([
                'email' => $this->upgradeMessage($organization, trans_choice(
                    'Your plan includes :count team member.|Your plan includes :count team members.', $limit, ['count' => $limit],
                )),
            ]);
        }
    }

    public function assertCanOpenJob(Organization $organization, ?Job $except = null): void
    {
        $limit = $this->planFor($organization)->limit('open_jobs');

        if ($limit !== null && $this->openJobs($organization, $except) >= $limit) {
            throw ValidationException::withMessages([
                'status' => $this->upgradeMessage($organization, trans_choice(
                    'Your plan allows :count open job at a time.|Your plan allows :count open jobs at a time.', $limit, ['count' => $limit],
                )).' '.__('You can still save this job as a draft.'),
            ]);
        }
    }

    public function acceptsMoreApplications(Job $job): bool
    {
        $organization = Organization::query()->find($job->organization_id);
        $limit = $organization ? $this->planFor($organization)->limit('applicants_per_job_month') : null;

        return $limit === null || ApplicationForm::withoutGlobalScopes()
            ->where('job_id', $job->id)
            ->where('submitted_at', '>=', now()->startOfMonth())
            ->count() < $limit;
    }

    private function seatsUsed(Organization $organization): int
    {
        $members = OrganizationMember::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organization->id)->count();
        $pending = TeamInvitation::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organization->id)
            ->where('status', TeamInvitationStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->count();

        return $members + $pending;
    }

    private function openJobs(Organization $organization, ?Job $except = null): int
    {
        return Job::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organization->id)
            ->where('status', JobStatus::Open->value)
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->count();
    }

    private function upgradeMessage(Organization $organization, string $reason): string
    {
        return __(':reason Upgrade your :plan plan in Billing to add more.', [
            'reason' => $reason,
            'plan' => $this->planFor($organization)->label(),
        ]);
    }
}
