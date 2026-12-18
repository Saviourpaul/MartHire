<?php

namespace App\Services\VideoRoom;

/**
 * The seam between Marthire and the video service (LiveKit Cloud in production,
 * FakeVideoRoomProvider in tests). Room names and identities are opaque: they
 * never carry names, emails or interview ids.
 */
interface VideoRoomProvider
{
    /** Create the room if it does not exist yet. Safe to call on every first join. */
    public function ensureRoom(string $room, int $maxParticipants, int $emptyTimeoutSeconds): void;

    /** A short-lived pass that lets one identity into one room with the given grant. */
    public function joinToken(string $room, RoomGrant $grant): string;

    public function removeParticipant(string $room, string $identity): void;

    /** Disconnect everyone and delete the room. A room that is already gone is not an error. */
    public function closeRoom(string $room): void;

    /**
     * Send a reliable data message from the server to everyone in the room.
     * Browsers cannot publish data themselves, so this is the only source.
     */
    public function sendData(string $room, string $data, string $topic): void;

    /** The wss:// URL browsers connect to. */
    public function serverUrl(): string;
}
