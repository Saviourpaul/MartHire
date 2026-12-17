<?php

namespace App\Services\VideoRoom;

/**
 * An in-memory provider for tests and for local work without LiveKit keys
 * (INTERVIEW_ROOM_DRIVER=fake). It records every call so tests can assert on them.
 */
class FakeVideoRoomProvider implements VideoRoomProvider
{
    /** @var array<string, array{max_participants: int, empty_timeout: int}> */
    public array $rooms = [];

    /** @var list<array{room: string, grant: RoomGrant}> */
    public array $tokens = [];

    /** @var list<array{room: string, identity: string}> */
    public array $removed = [];

    /** @var list<string> */
    public array $closed = [];

    /** @var list<array{room: string, data: string, topic: string}> */
    public array $data = [];

    /** Makes sendData fail, as LiveKit might. */
    public bool $failSendData = false;

    public function ensureRoom(string $room, int $maxParticipants, int $emptyTimeoutSeconds): void
    {
        $this->rooms[$room] ??= ['max_participants' => $maxParticipants, 'empty_timeout' => $emptyTimeoutSeconds];
    }

    public function joinToken(string $room, RoomGrant $grant): string
    {
        $this->tokens[] = ['room' => $room, 'grant' => $grant];

        return 'fake-token-'.count($this->tokens);
    }

    public function removeParticipant(string $room, string $identity): void
    {
        $this->removed[] = ['room' => $room, 'identity' => $identity];
    }

    public function closeRoom(string $room): void
    {
        unset($this->rooms[$room]);
        $this->closed[] = $room;
    }

    public function sendData(string $room, string $data, string $topic): void
    {
        if ($this->failSendData) {
            throw new \RuntimeException('The video service did not accept the message.');
        }

        $this->data[] = ['room' => $room, 'data' => $data, 'topic' => $topic];
    }

    public function serverUrl(): string
    {
        return 'wss://fake.livekit.test';
    }
}
