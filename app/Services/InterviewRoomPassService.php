<?php

namespace App\Services;

use App\Enums\InterviewParticipantKind;
use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\User;
use App\Services\VideoRoom\RoomGrant;
use App\Services\VideoRoom\VideoRoomProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Issues room passes (LiveKit access tokens) to people the join policy already
 * let in. The pass is returned once and never stored or logged.
 */
class InterviewRoomPassService
{
    /**
     * LiveKit Cloud revokes a removed person's pass for ten minutes, so a pass
     * must not outlive that. People already connected are not affected:
     * LiveKit refreshes their pass every five minutes.
     */
    private const MAX_TTL_SECONDS = 10 * 60;

    public function __construct(
        private InterviewRoomSessionService $sessions,
        private InterviewRoomAccess $access,
        private VideoRoomProvider $provider,
        private ActivityLogger $activityLogger,
    ) {}

    /** @return array{url: string, token: string, identity: string, expires_at: string, session: string, consent_required: list<string>} */
    public function issue(Interview $interview, User $user): array
    {
        $kind = $this->access->kindFor($user, $interview);
        abort_if($kind === null, 403);

        [$session, $participant] = DB::transaction(function () use ($interview, $user, $kind): array {
            Interview::query()->whereKey($interview->id)->lockForUpdate()->first();
            $session = $this->sessions->openFor($interview);
            // Checked again under the lock that ending and removal also take,
            // so a pass request cannot slip in just after either.
            abort_unless($session->status->isOpen(), 410, __('This interview has ended.'));
            $participant = $this->sessions->participant($session, $user, $kind);
            abort_if($participant->removed_at !== null, 403, __('You were removed from this interview.'));

            if ($kind === InterviewParticipantKind::Moderator && $participant->wasRecentlyCreated) {
                $this->activityLogger->record($interview->organization_id, $interview->applicationForm, $user, 'interview', [
                    'action' => 'interview_moderator_joined',
                    'interview_id' => $interview->id,
                    'session_id' => $session->id,
                ]);
            }

            return [$session, $participant];
        });

        $expiresAt = $this->expiresAt($interview);
        $grant = $this->grant($interview, $user, $participant, $kind, (int) now()->diffInSeconds($expiresAt, true));

        return [
            'url' => $this->provider->serverUrl(),
            'token' => $this->provider->joinToken($session->livekit_room, $grant),
            'identity' => $participant->identity,
            'expires_at' => $expiresAt->toIso8601String(),
            'session' => $session->id,
            // Transcription consent arrives with Phase 2.
            'consent_required' => [],
        ];
    }

    private function expiresAt(Interview $interview): CarbonImmutable
    {
        $cap = CarbonImmutable::now()->addSeconds(self::MAX_TTL_SECONDS);
        $close = CarbonImmutable::instance($interview->joinWindowClosesAt());

        return $close->lessThan($cap) ? $close : $cap;
    }

    private function grant(Interview $interview, User $user, InterviewParticipant $participant, InterviewParticipantKind $kind, int $ttl): RoomGrant
    {
        $name = $this->access->displayName($user, $interview, $kind);

        $attributes = match ($kind) {
            InterviewParticipantKind::Candidate => ['kind' => 'candidate'],
            InterviewParticipantKind::Moderator => ['kind' => 'moderator'],
            default => ['kind' => 'panelist', 'role' => $this->access->panelist($user, $interview)->role->value],
        };

        return new RoomGrant(
            identity: $participant->identity,
            name: $name,
            ttlSeconds: $ttl,
            // Chat goes through Laravel, which checks, saves and broadcasts it.
            // Browsers may not publish data, so nobody can fake a message.
            canPublishData: false,
            roomAdmin: $kind === InterviewParticipantKind::Moderator,
            attributes: $attributes,
        );
    }
}
