<?php

namespace App\Services;

use App\Enums\InterviewParticipantKind;
use App\Models\Interview;
use App\Models\InterviewPanelist;
use App\Models\User;
use App\Support\OrganizationPermissions;

/**
 * Who someone would be in an interview's room, if anyone. Seeing the
 * candidate grants nothing: only the candidate, active named panelists and
 * members holding manage_interviews (as moderators) have a part.
 */
class InterviewRoomAccess
{
    public function __construct(private OrganizationPermissions $permissions) {}

    public function kindFor(User $user, Interview $interview): ?InterviewParticipantKind
    {
        $application = $interview->applicationForm;

        if ($application === null) {
            return null;
        }

        if ($user->isApplicant()) {
            return $user->isActive() && $user->hasVerifiedEmail() && ! $user->trashed() && $application->user_id === $user->id
                ? InterviewParticipantKind::Candidate
                : null;
        }

        if ($this->panelist($user, $interview) !== null && $this->permissions->can($user, 'join_interviews', application: $application)) {
            return InterviewParticipantKind::Panelist;
        }

        return $this->permissions->can($user, 'manage_interviews', application: $application)
            ? InterviewParticipantKind::Moderator
            : null;
    }

    public function panelist(User $user, Interview $interview): ?InterviewPanelist
    {
        return InterviewPanelist::withoutGlobalScopes()->where('interview_id', $interview->id)
            ->where('user_id', $user->id)->whereNull('removed_at')->first();
    }
}
