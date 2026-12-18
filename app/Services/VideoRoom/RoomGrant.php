<?php

namespace App\Services\VideoRoom;

/** What one room pass allows. Built by the join policy, read by the provider. */
final readonly class RoomGrant
{
    public function __construct(
        public string $identity,
        public string $name,
        public int $ttlSeconds,
        public bool $canPublish = true,
        public bool $canSubscribe = true,
        public bool $canPublishData = true,
        public bool $roomAdmin = false,
        /** @var array<string, string> */
        public array $attributes = [],
    ) {}
}
