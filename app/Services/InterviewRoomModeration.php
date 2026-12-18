<?php

namespace App\Services;

use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\InterviewSession;
use App\Models\User;
use App\Services\VideoRoom\VideoRoomProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Ending the interview and removing people. The caller has passed the
 * endRoom / removeFromRoom policy; the room's state is checked again here,
 * under a lock, so two moderators acting at once cannot race.
 *
 * Removal goes through LiveKit's RemoveParticipant, which on LiveKit Cloud
 * also revokes the person's pass for ten minutes. Passes last at most ten
 * minutes (InterviewRoomPassService), and Laravel issues no new pass to a
 * removed person or to anyone once the interview has ended.
 */
class InterviewRoomModeration
{
    public function __construct(
        private InterviewRoomSessionService $sessions,
        private VideoRoomProvider $provider,
        private ActivityLogger $activityLogger,
    ) {}

    public function end(Interview $interview, User $actor): void
    {
        DB::transaction(function () use ($interview, $actor): void {
            $session = $this->lockOpenSession($interview);
            $identities = InterviewParticipant::withoutGlobalScopes()->where('session_id', $session->id)
                ->whereNull('removed_at')->pluck('identity');

            // Revoke every pass first (after commit, in this order), then close the room.
            foreach ($identities as $identity) {
                DB::afterCommit(fn () => $this->provider->removeParticipant($session->livekit_room, $identity));
            }
            $this->sessions->close($interview, 'ended_by_host', $actor);

            $this->activityLogger->record($interview->organization_id, $interview->applicationForm, $actor, 'interview', [
                'action' => 'interview_room_ended',
                'interview_id' => $interview->id,
                'session_id' => $session->id,
            ]);
        });
    }

    public function remove(Interview $interview, User $actor, string $identity): void
    {
        DB::transaction(function () use ($interview, $actor, $identity): void {
            $session = $this->lockOpenSession($interview);
            // Only someone in this interview's open room can be reached.
            $participant = InterviewParticipant::withoutGlobalScopes()->where('session_id', $session->id)
                ->where('identity', $identity)->lockForUpdate()->first();

            if ($participant === null) {
                throw new NotFoundHttpException;
            }

            if ($participant->user_id === $actor->id) {
                throw ValidationException::withMessages(['identity' => __('Use Leave to leave the interview yourself.')]);
            }

            if ($participant->removed_at !== null) {
                return;
            }

            $participant->forceFill(['removed_at' => now(), 'removed_by' => $actor->id])->save();
            DB::afterCommit(fn () => $this->provider->removeParticipant($session->livekit_room, $participant->identity));

            $this->activityLogger->record($interview->organization_id, $interview->applicationForm, $actor, 'interview', [
                'action' => 'interview_participant_removed',
                'interview_id' => $interview->id,
                'session_id' => $session->id,
                'participant_kind' => $participant->kind->value,
            ]);
        });
    }

    private function lockOpenSession(Interview $interview): InterviewSession
    {
        Interview::withoutGlobalScopes()->whereKey($interview->id)->lockForUpdate()->first();
        $session = InterviewSession::withoutGlobalScopes()->where('interview_id', $interview->id)
            ->where('interview_version', $interview->version)->lockForUpdate()->first();

        if ($session === null || ! $session->status->isOpen()) {
            throw new HttpException(409, __('The room is not open.'));
        }

        return $session;
    }
}
