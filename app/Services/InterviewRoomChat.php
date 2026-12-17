<?php

namespace App\Services;

use App\Models\Interview;
use App\Models\InterviewParticipant;
use App\Models\InterviewRoomMessage;
use App\Models\User;
use App\Services\VideoRoom\VideoRoomProvider;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Room chat. Laravel is the only sender: it saves each line (encrypted), then
 * broadcasts it to the room through LiveKit's server API. Browsers hold no
 * right to publish data, so a line cannot be faked or kept off the record.
 */
class InterviewRoomChat
{
    public const TOPIC = 'marthire.chat';

    /** Most lines a browser loads at once; older ones stay saved. */
    private const HISTORY_LIMIT = 200;

    public function __construct(
        private InterviewRoomAccess $access,
        private VideoRoomProvider $provider,
    ) {}

    /** The caller has passed the chat policy, so $participant is theirs and in the open room. */
    public function post(Interview $interview, User $user, InterviewParticipant $participant, string $body): InterviewRoomMessage
    {
        $session = $participant->session;

        $message = new InterviewRoomMessage;
        $message->organization_id = $interview->organization_id;
        $message->interview_id = $interview->id;
        $message->session_id = $session->id;
        $message->user_id = $user->id;
        $message->sender_kind = $participant->kind;
        $message->sender_name = $this->access->displayName($user, $interview, $participant->kind);
        $message->body = $body;
        $message->save();

        try {
            $this->provider->sendData($session->livekit_room, json_encode($message->broadcastPayload(), JSON_THROW_ON_ERROR), self::TOPIC);
        } catch (Throwable $exception) {
            // The line is saved; people in the room see it when they next load the chat.
            report($exception);
        }

        return $message;
    }

    /** @return Collection<int, InterviewRoomMessage> The open room's chat, oldest first. */
    public function history(InterviewParticipant $participant): Collection
    {
        return InterviewRoomMessage::withoutGlobalScopes()->where('session_id', $participant->session_id)
            ->orderByDesc('created_at')->orderByDesc('id')->limit(self::HISTORY_LIMIT)->get()->reverse()->values();
    }

    /** @return array{id: string, name: string, kind: string, body: string, sent_at: string, mine: bool} */
    public function present(InterviewRoomMessage $message, User $viewer): array
    {
        return $message->broadcastPayload() + ['mine' => $message->user_id === $viewer->id];
    }
}
