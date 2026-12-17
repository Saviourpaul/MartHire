<?php

namespace App\Policies;

use App\Enums\CandidatePipelineStage;
use App\Enums\InterviewPanelRole;
use App\Enums\InterviewParticipantKind;
use App\Models\ApplicationForm;
use App\Models\Interview;
use App\Models\User;
use App\Services\Billing\PlanLimits;
use App\Services\InterviewRoomAccess;
use App\Support\OrganizationPermissions;
use Illuminate\Auth\Access\Response;

class InterviewPolicy
{
    /** Refusal codes for someone on the interview whose room is closed to them. */
    public const ROOM_CLOSED_CODES = ['room_ended', 'room_removed'];

    public function __construct(
        private OrganizationPermissions $permissions,
        private InterviewRoomAccess $access,
        private PlanLimits $planLimits,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->membership($user) !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Interview $interview): bool
    {
        $application = $interview->applicationForm;

        if (! $application) {
            return false;
        }

        return ($user->isApplicant() && $user->isActive() && $user->hasVerifiedEmail()
                && ! $user->trashed() && $application->user_id === $user->id)
            || $this->permissions->can($user, 'view_candidates', application: $application);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, ApplicationForm $application): bool
    {
        return $application->status === CandidatePipelineStage::Interview
            && $this->permissions->can($user, 'send_candidate_email', application: $application)
            && $application->hasAvailableApplicantAccount();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Interview $interview): bool
    {
        return $this->send($user, $interview)
            && $interview->applicationForm?->hasAvailableApplicantAccount() === true;
    }

    public function reschedule(User $user, Interview $interview): bool
    {
        return $this->send($user, $interview)
            && $interview->applicationForm?->hasAvailableApplicantAccount() === true;
    }

    public function cancel(User $user, Interview $interview): bool
    {
        return $this->send($user, $interview);
    }

    public function complete(User $user, Interview $interview): bool
    {
        return $this->manageCompletion($user, $interview) && $interview->canBeCompleted();
    }

    public function manageCompletion(User $user, Interview $interview): bool
    {
        return $interview->applicationForm !== null
            && $this->permissions->can($user, 'move_candidates', application: $interview->applicationForm);
    }

    public function send(User $user, Interview $interview): bool
    {
        return $interview->applicationForm !== null
            && $this->permissions->can($user, 'send_candidate_email', application: $interview->applicationForm);
    }

    /**
     * Name or remove panelists while it is an active room interview: members
     * with manage_interviews, or the host who scheduled it if they can still
     * email the candidate.
     */
    public function managePanel(User $user, Interview $interview): bool
    {
        if (! $interview->usesBuiltInRoom() || ! $interview->status->isActive() || $interview->applicationForm === null) {
            return false;
        }

        return $this->permissions->can($user, 'manage_interviews', application: $interview->applicationForm)
            || ($this->isHost($user, $interview) && $this->update($user, $interview));
    }

    /** Mute, remove and end in the room: the host, or members with manage_interviews. */
    public function moderate(User $user, Interview $interview): bool
    {
        return $interview->usesBuiltInRoom() && $interview->applicationForm !== null
            && ($this->permissions->can($user, 'manage_interviews', application: $interview->applicationForm)
                || ($this->isHost($user, $interview) && $this->permissions->can($user, 'join_interviews', application: $interview->applicationForm)));
    }

    /** End the interview for everyone (host or moderator, room open). */
    public function endRoom(User $user, Interview $interview): Response
    {
        return $this->moderation($user, $interview, __('Only the host or a moderator can end the interview.'));
    }

    /** Remove someone from the room (host or moderator, room open). */
    public function removeFromRoom(User $user, Interview $interview): Response
    {
        return $this->moderation($user, $interview, __('Only the host or a moderator can remove people.'));
    }

    /**
     * Read or send room chat: every join rule, and the person must be in the
     * room that is open now (holding a pass, not removed).
     */
    public function chat(User $user, Interview $interview, ?int $version = null): Response
    {
        $decision = $this->join($user, $interview, $version);

        if ($decision->denied()) {
            return $decision;
        }

        return $this->access->activeParticipant($user, $interview) !== null
            ? Response::allow()
            : Response::deny(__('Join the room to use the chat.'));
    }

    /**
     * Read your own private notes on an interview: named panelists and
     * moderators only, before, during or after it. Never the candidate.
     */
    public function viewNotes(User $user, Interview $interview): Response
    {
        if (! $interview->usesBuiltInRoom()) {
            return Response::denyAsNotFound();
        }

        if ($user->isApplicant()) {
            return Response::deny();
        }

        if ($this->permissions->membership($user)?->organization_id !== $interview->organization_id) {
            return Response::denyAsNotFound();
        }

        return in_array($this->access->kindFor($user, $interview), [InterviewParticipantKind::Panelist, InterviewParticipantKind::Moderator], true)
            ? Response::allow()
            : Response::deny(__('You are not on this interview\'s panel.'));
    }

    /** Change your notes: as viewNotes, on a plan that includes the room. Notes stay readable after a downgrade. */
    public function writeNotes(User $user, Interview $interview): Response
    {
        $decision = $this->viewNotes($user, $interview);

        if ($decision->denied()) {
            return $decision;
        }

        return $this->planLimits->allows($interview->organization, 'interview_room')
            ? Response::allow()
            : Response::denyWithStatus(402, __('The Marthire Interview Room is included in the Starter and Pro plans.'));
    }

    /**
     * Open the room page: every join rule except the time window, because
     * before the room opens the page says when to come back.
     */
    public function viewRoom(User $user, Interview $interview, ?int $version = null): Response
    {
        $decision = $this->join($user, $interview, $version);

        // Not yet open, ended or removed: the page explains it. Every other refusal stands.
        return $decision->status() === 409 || in_array($decision->code(), self::ROOM_CLOSED_CODES, true)
            ? Response::allow() : $decision;
    }

    /**
     * Get a room pass. Refusals carry their own status so the room can say why:
     * 404 no room, 403 not a participant, 402 plan, 410 changed or cancelled,
     * 409 outside the join window.
     */
    public function join(User $user, Interview $interview, ?int $version = null): Response
    {
        if (! $interview->usesBuiltInRoom()) {
            return Response::denyAsNotFound();
        }

        // Another organization's member does not learn the interview exists.
        if (! $user->isApplicant() && $this->permissions->membership($user)?->organization_id !== $interview->organization_id) {
            return Response::denyAsNotFound();
        }

        if ($this->access->kindFor($user, $interview) === null) {
            return Response::deny(__('You are not on this interview\'s panel.'));
        }

        if (! $this->planLimits->allows($interview->organization, 'interview_room')) {
            return Response::denyWithStatus(402, __('The Marthire Interview Room is included in the Starter and Pro plans.'));
        }

        if (! $interview->status->isActive() || ($version !== null && $version !== $interview->version)) {
            return Response::denyWithStatus(410, __('This interview was changed or cancelled. Use the link in your latest invitation.'));
        }

        // Once the host ends it, nobody gets back into this version's room.
        $session = $this->access->currentSession($interview);
        if ($session !== null && ! $session->status->isOpen()) {
            return Response::denyWithStatus(410, __('This interview has ended.'), 'room_ended');
        }

        if ($this->access->wasRemoved($user, $interview)) {
            return Response::deny(__('You were removed from this interview.'), 'room_removed');
        }

        if (! $interview->isInJoinWindow()) {
            return Response::denyWithStatus(409, __('The room opens :minutes minutes before the interview and closes :late minutes after it ends.', [
                'minutes' => (int) config('interviews.room.join_early_minutes', 15),
                'late' => (int) config('interviews.room.join_late_minutes', 30),
            ]));
        }

        return Response::allow();
    }

    private function moderation(User $user, Interview $interview, string $refusal): Response
    {
        if (! $interview->usesBuiltInRoom()) {
            return Response::denyAsNotFound();
        }

        if ($user->isApplicant()) {
            return Response::deny($refusal);
        }

        // Another organization's member does not learn the interview exists.
        if ($this->permissions->membership($user)?->organization_id !== $interview->organization_id) {
            return Response::denyAsNotFound();
        }

        if (! $this->moderate($user, $interview)) {
            return Response::deny($refusal);
        }

        return $this->access->openSession($interview) !== null
            ? Response::allow()
            : Response::denyWithStatus(409, __('The room is not open.'));
    }

    private function isHost(User $user, Interview $interview): bool
    {
        return $this->access->panelist($user, $interview)?->role === InterviewPanelRole::Host;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Interview $interview): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Interview $interview): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Interview $interview): bool
    {
        return false;
    }
}
