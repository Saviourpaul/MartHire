<?php

namespace App\Support;

use App\Enums\CandidatePipelineStage;
use App\Enums\OrganizationRole;
use App\Models\ApplicationForm;
use App\Models\Job;
use App\Models\JobPostMember;
use App\Models\OrganizationMember;
use App\Models\Scopes\OrganizationScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class OrganizationPermissions
{
    /** @var array<string, list<string>> */
    public const ROLE_PERMISSIONS = [
        'owner' => ['view_jobs', 'create_jobs', 'edit_jobs', 'delete_jobs', 'view_candidates', 'view_documents', 'assign_candidates', 'move_candidates', 'select_candidates', 'add_notes', 'submit_evaluations', 'view_all_evaluations', 'create_tasks', 'own_tasks', 'manage_team', 'hiring_settings', 'assign_job_members', 'send_candidate_email', 'manage_email_templates', 'manage_billing', 'manage_interviews', 'join_interviews'],
        'hr_manager' => ['view_jobs', 'create_jobs', 'edit_jobs', 'delete_jobs', 'view_candidates', 'view_documents', 'assign_candidates', 'move_candidates', 'select_candidates', 'add_notes', 'submit_evaluations', 'view_all_evaluations', 'create_tasks', 'own_tasks', 'manage_team', 'assign_job_members', 'send_candidate_email', 'manage_email_templates', 'manage_interviews', 'join_interviews'],
        'recruiter' => ['view_jobs', 'create_jobs', 'edit_jobs', 'view_candidates', 'view_documents', 'assign_candidates', 'move_candidates', 'add_notes', 'submit_evaluations', 'view_all_evaluations', 'create_tasks', 'own_tasks', 'send_candidate_email', 'join_interviews'],
        'hiring_manager' => ['view_jobs', 'view_candidates', 'view_documents', 'move_candidates', 'select_candidates', 'add_notes', 'submit_evaluations', 'view_all_evaluations', 'create_tasks', 'own_tasks', 'join_interviews'],
        'interviewer' => ['view_jobs', 'view_candidates', 'add_notes', 'submit_evaluations', 'own_tasks', 'join_interviews'],
    ];

    /**
     * Active memberships already looked up in this request (or queued job),
     * keyed by "organization:user". A list page asks can() several times per
     * row, so without this every check repeated the same query. The user's own
     * state is still checked on every call; only the membership row is cached,
     * and any membership write flushes the cache (see OrganizationMember).
     *
     * @var array<string, OrganizationMember|false>
     */
    private array $memberships = [];

    public function __construct(private OrganizationContext $context) {}

    /** @return list<string> organization roles that hold `$permission` */
    public static function rolesWith(string $permission): array
    {
        return array_keys(array_filter(self::ROLE_PERMISSIONS, fn (array $permissions): bool => in_array($permission, $permissions, true)));
    }

    public function membership(User $user): ?OrganizationMember
    {
        $organizationId = $this->context->organizationId();

        if (! $user->isOrganization() || ! $user->isActive() || ! $user->hasVerifiedEmail() || $user->trashed() || ! $organizationId) {
            return null;
        }

        $key = $organizationId.':'.$user->getKey();

        if (! array_key_exists($key, $this->memberships)) {
            $this->memberships[$key] = OrganizationMember::withoutGlobalScope(OrganizationScope::class)
                ->where('organization_id', $organizationId)->where('user_id', $user->id)
                ->where('status', 'active')->first() ?? false;
        }

        return $this->memberships[$key] ?: null;
    }

    public function flushMemberships(): void
    {
        $this->memberships = [];
    }

    public function can(User $user, string $permission, ?Job $job = null, ?ApplicationForm $application = null): bool
    {
        $membership = $this->membership($user);

        if (! $membership || ! in_array($permission, self::ROLE_PERMISSIONS[$membership->role->value] ?? [], true)) {
            return false;
        }

        if ($job && ! $this->canAccessJob($user, $job, $membership)) {
            return false;
        }

        return ! $application || ($application->organization_id === $membership->organization_id
            && $this->canAccessJob($user, $application->job, $membership)
            && ($membership->role !== OrganizationRole::Interviewer || $this->hasReachedInterview($application)));
    }

    public function canAccessJob(User $user, Job $job, ?OrganizationMember $membership = null): bool
    {
        $membership ??= $this->membership($user);

        if (! $membership || $job->organization_id !== $membership->organization_id) {
            return false;
        }

        return in_array($membership->role, [OrganizationRole::Owner, OrganizationRole::HrManager], true)
            || JobPostMember::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $membership->organization_id)
                ->where('job_id', $job->id)->where('user_id', $user->id)->exists();
    }

    public function scopeJobs(Builder $query, User $user): Builder
    {
        $membership = $this->membership($user);

        if (! $membership) {
            return $query->whereRaw('1 = 0');
        }

        $query->where($query->getModel()->qualifyColumn('organization_id'), $membership->organization_id);

        if (! in_array($membership->role, [OrganizationRole::Owner, OrganizationRole::HrManager], true)) {
            $query->whereIn($query->getModel()->qualifyColumn('id'), JobPostMember::query()->select('job_id')->where('user_id', $user->id));
        }

        return $query;
    }

    public function scopeApplications(Builder $query, User $user): Builder
    {
        $membership = $this->membership($user);

        if (! $membership) {
            return $query->whereRaw('1 = 0');
        }

        $query->where($query->getModel()->qualifyColumn('organization_id'), $membership->organization_id)
            ->whereHas('job', fn (Builder $jobs): Builder => $this->scopeJobs($jobs, $user));

        if ($membership->role === OrganizationRole::Interviewer) {
            // Qualified: callers may join job_posts, which has its own status column.
            $query->where(function (Builder $candidates): void {
                $candidates->whereIn($candidates->getModel()->qualifyColumn('status'), [CandidatePipelineStage::Interview->value, CandidatePipelineStage::Selected->value])
                    ->orWhereHas('statusHistories', fn (Builder $history): Builder => $history->where('to_status', CandidatePipelineStage::Interview->value));
            });
        }

        return $query;
    }

    private function hasReachedInterview(ApplicationForm $application): bool
    {
        return in_array($application->status, [CandidatePipelineStage::Interview, CandidatePipelineStage::Selected], true)
            || $application->statusHistories()->where('to_status', CandidatePipelineStage::Interview->value)->exists();
    }
}
