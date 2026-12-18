<?php

namespace App\Services\VideoRoom;

use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\RoomCreateOptions;
use Agence104\LiveKit\RoomServiceClient;
use Agence104\LiveKit\VideoGrant;
use Livekit\DataPacket\Kind as DataPacket_Kind;
use RuntimeException;
use Twirp\Error as TwirpError;
use Twirp\ErrorCode;

/** LiveKit Cloud through agence104/livekit-server-sdk (proved in the Phase 0 spike). */
class LiveKitRoomProvider implements VideoRoomProvider
{
    public function ensureRoom(string $room, int $maxParticipants, int $emptyTimeoutSeconds): void
    {
        // CreateRoom returns the existing room when the name is taken, so this is safe to repeat.
        $this->rooms()->createRoom((new RoomCreateOptions)
            ->setName($room)
            ->setMaxParticipants($maxParticipants)
            ->setEmptyTimeout($emptyTimeoutSeconds));
    }

    public function joinToken(string $room, RoomGrant $grant): string
    {
        $video = (new VideoGrant)
            ->setRoomJoin()
            ->setRoomName($room)
            ->setCanPublish($grant->canPublish)
            ->setCanSubscribe($grant->canSubscribe)
            ->setCanPublishData($grant->canPublishData)
            ->setCanUpdateOwnMetadata(false);

        if ($grant->canPublish) {
            $video->setCanPublishSources(['camera', 'microphone', 'screen_share', 'screen_share_audio']);
        }

        if ($grant->roomAdmin) {
            $video->setRoomAdmin();
        }

        [$key, $secret] = $this->keys();

        return (new AccessToken($key, $secret))
            ->init((new AccessTokenOptions)
                ->setIdentity($grant->identity)
                ->setName($grant->name)
                ->setTtl($grant->ttlSeconds)
                ->setAttributes($grant->attributes))
            ->setGrant($video)
            ->toJwt();
    }

    public function removeParticipant(string $room, string $identity): void
    {
        $this->ignoreMissing(fn () => $this->rooms()->removeParticipant($room, $identity));
    }

    public function closeRoom(string $room): void
    {
        $this->ignoreMissing(fn () => $this->rooms()->deleteRoom($room));
    }

    public function sendData(string $room, string $data, string $topic): void
    {
        $this->rooms()->sendData($room, $data, DataPacket_Kind::RELIABLE, [], $topic);
    }

    public function serverUrl(): string
    {
        return (string) config('services.livekit.url');
    }

    private function rooms(): RoomServiceClient
    {
        [$key, $secret] = $this->keys();

        return new RoomServiceClient(preg_replace('#^wss://#', 'https://', $this->serverUrl()), $key, $secret);
    }

    /** @return array{0: string, 1: string} */
    private function keys(): array
    {
        $key = (string) config('services.livekit.api_key');
        $secret = (string) config('services.livekit.api_secret');

        if ($key === '' || $secret === '' || $this->serverUrl() === '') {
            throw new RuntimeException('LiveKit is not configured: set LIVEKIT_URL, LIVEKIT_API_KEY and LIVEKIT_API_SECRET.');
        }

        return [$key, $secret];
    }

    private function ignoreMissing(callable $call): void
    {
        try {
            $call();
        } catch (TwirpError $error) {
            if ($error->getErrorCode() !== ErrorCode::NotFound) {
                throw $error;
            }
        }
    }
}
