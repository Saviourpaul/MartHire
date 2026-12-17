<?php

namespace App\Services;

use App\Enums\InterviewParticipantKind;
use App\Models\Interview;
use App\Models\InterviewPanelist;
use App\Models\InterviewParticipant;
use App\Models\InterviewSession;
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

    /**
     * The person's place in the room that is open now (this interview version),
     * if they have joined it and were not removed. Chat needs this, not just a
     * right to join: only people actually in the room take part.
     */
    public function activeParticipant(User $user, Interview $interview): ?InterviewParticipant
    {
        $session = InterviewSession::withoutGlobalScopes()->where('interview_id', $interview->id)
            ->where('interview_version', $interview->version)->open()->first();

        return $session === null ? null : InterviewParticipant::withoutGlobalScopes()
            ->where('session_id', $session->id)->where('user_id', $user->id)->whereNull('removed_at')->first();
    }

    /** The room of the interview's current version, whatever its state. */
    public function currentSession(Interview $interview): ?InterviewSession
    {
        return InterviewSession::withoutGlobalScopes()->where('interview_id', $interview->id)
            ->where('interview_version', $interview->version)->first();
    }

    /** The room of the current version, if it is open. */
    public function openSession(Interview $interview): ?InterviewSession
    {
        $session = $this->currentSession($interview);

        return $session?->status->isOpen() ? $session : null;
    }

    /** Whether a moderator removed this person from the current version's room. */
    public function wasRemoved(User $user, Interview $interview): bool
    {
        $session = $this->currentSession($interview);

        return $session !== null && InterviewParticipant::withoutGlobalScopes()->where('session_id', $session->id)
            ->where('user_id', $user->id)->whereNotNull('removed_at')->exists();
    }

    /** The name everyone in the room sees: the candidate's application name, or the member's name. */
    public function displayName(User $user, Interview $interview, InterviewParticipantKind $kind): string
    {
        return match ($kind) {
            InterviewParticipantKind::Candidate => trim($interview->applicationForm->first_name.' '.$interview->applicationForm->last_name),
            InterviewParticipantKind::Moderator => trim($user->first_name.' '.$user->last_name).' '.__('(moderator)'),
            default => trim($user->first_name.' '.$user->last_name),
        };
    }

    public function panelist(User $user, Interview $interview): ?InterviewPanelist
    {
        return InterviewPanelist::withoutGlobalScopes()->where('interview_id', $interview->id)
            ->where('user_id', $user->id)->whereNull('removed_at')->first();
    }
}
