<?php

namespace App\Services;

use App\Enums\InterviewParticipantKind;
use App\Enums\InterviewSessionStatus;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\InterviewSession;
use App\Models\User;
use App\Services\VideoRoom\VideoRoomProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens and closes the video room of an interview version and keeps the
 * participant list. Who may join is decided before this runs (slice 4's join
 * policy); this class only records and provisions.
 */
class InterviewRoomSessionService
{
    public function __construct(private VideoRoomProvider $provider) {}

    /**
     * The open session for the interview's current version, created (with its
     * room) on the first join. Callers hold the interview lock.
     */
    public function openFor(Interview $interview): InterviewSession
    {
        $session = InterviewSession::query()->where('interview_id', $interview->id)
            ->where('interview_version', $interview->version)->lockForUpdate()->first();

        if ($session === null) {
            $session = InterviewSession::create([
                'organization_id' => $interview->organization_id,
                'interview_id' => $interview->id,
                'interview_version' => $interview->version,
                'livekit_room' => (string) Str::ulid(),
                'status' => InterviewSessionStatus::Open,
                'opened_at' => now(),
            ]);
        }

        if ($session->status->isOpen()) {
            // Panelists + the candidate + the co-pilot agent. Moderators are added
            // to the count when they join (see participant()).
            $this->provider->ensureRoom(
                $session->livekit_room,
                $interview->panelists()->active()->count() + 2,
                (int) config('interviews.room.empty_timeout', 600),
            );
        }

        return $session;
    }

    /** The participant row for this person in this session, with a stable opaque identity. */
    public function participant(InterviewSession $session, User $user, InterviewParticipantKind $kind): InterviewParticipant
    {
        $participant = InterviewParticipant::query()->where('session_id', $session->id)
            ->where('user_id', $user->id)->lockForUpdate()->first();

        return $participant ?? InterviewParticipant::create([
            'session_id' => $session->id,
            'organization_id' => $session->organization_id,
            'user_id' => $user->id,
            'identity' => $kind->identityPrefix().'_'.Str::ulid(),
            'kind' => $kind,
        ]);
    }

    /**
     * Close every open session of the interview (reschedule, cancel, end). The
     * room is deleted after the transaction commits, so a rollback leaves it.
     */
    public function close(Interview $interview, string $reason, ?User $actor = null): void
    {
        $sessions = InterviewSession::query()->where('interview_id', $interview->id)->open()->lockForUpdate()->get();

        foreach ($sessions as $session) {
            $session->forceFill([
                'status' => InterviewSessionStatus::Ended,
                'ended_at' => now(),
                'ended_by' => $actor?->id,
                'end_reason' => $reason,
            ])->save();

            DB::afterCommit(fn () => $this->provider->closeRoom($session->livekit_room));
        }
    }
}
