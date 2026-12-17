<?php

namespace App\Services;

use App\Enums\InterviewPanelRole;
use App\Models\ActivityLog;
use App\Models\ApplicationForm;
use App\Models\Interview;
use App\Models\InterviewPanelist;
use App\Models\User;
use App\Support\OrganizationPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * The named panel of a Marthire room interview. Only panelists (and audited
 * moderators) may join the room, so every change here is logged.
 */
class InterviewPanelService
{
    public function __construct(
        private OrganizationPermissions $permissions,
        private ActivityLogger $activityLogger,
    ) {}

    /** Name the scheduler as host when a room interview is created. */
    public function addHost(Interview $interview, User $scheduler): InterviewPanelist
    {
        return $this->upsert($interview, $scheduler, InterviewPanelRole::Host, $scheduler);
    }

    public function add(Interview $interview, User $actor, User $member, InterviewPanelRole $role): InterviewPanelist
    {
        return DB::transaction(function () use ($interview, $actor, $member, $role): InterviewPanelist {
            Gate::forUser($actor)->authorize('managePanel', $interview);

            if (! $this->eligible($interview, $member)) {
                throw ValidationException::withMessages(['user_id' => __('Choose an active team member who can see this candidate.')]);
            }

            $panelist = $this->upsert($interview, $member, $role, $actor);
            $this->record($interview, $actor, 'interview_panelist_added', $member, $role);

            return $panelist;
        });
    }

    public function remove(InterviewPanelist $panelist, User $actor): InterviewPanelist
    {
        return DB::transaction(function () use ($panelist, $actor): InterviewPanelist {
            $interview = $panelist->interview;
            Gate::forUser($actor)->authorize('managePanel', $interview);

            if ($panelist->role === InterviewPanelRole::Host
                && $interview->panelists()->active()->where('role', InterviewPanelRole::Host)->count() === 1) {
                throw ValidationException::withMessages(['panelist' => __('Name another host before removing the last one.')]);
            }

            $panelist->forceFill(['removed_at' => now()])->save();
            $this->record($interview, $actor, 'interview_panelist_removed', $panelist->user, $panelist->role);

            return $panelist;
        });
    }

    /** A member can be named when they hold `join_interviews` and can see this candidate. */
    public function eligible(Interview $interview, User $member): bool
    {
        return $interview->applicationForm !== null && $this->canJoin($interview->applicationForm, $member);
    }

    public function canJoin(ApplicationForm $application, User $member): bool
    {
        return $this->permissions->can($member, 'join_interviews', application: $application);
    }

    private function upsert(Interview $interview, User $member, InterviewPanelRole $role, User $addedBy): InterviewPanelist
    {
        $panelist = InterviewPanelist::query()->firstOrNew(['interview_id' => $interview->id, 'user_id' => $member->id]);
        $panelist->fill([
            'organization_id' => $interview->organization_id,
            'role' => $role,
            'added_by' => $addedBy->id,
            'removed_at' => null,
        ])->save();

        return $panelist;
    }

    private function record(Interview $interview, User $actor, string $action, ?User $member, InterviewPanelRole $role): ActivityLog
    {
        return $this->activityLogger->record($interview->organization_id, $interview->applicationForm, $actor, 'interview', [
            'action' => $action,
            'interview_id' => $interview->id,
            'panelist_id' => $member?->id,
            'panelist_name' => $member ? trim($member->first_name.' '.$member->last_name) : null,
            'panel_role' => $role->value,
        ]);
    }
}
