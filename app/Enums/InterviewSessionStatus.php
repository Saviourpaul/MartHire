<?php

namespace App\Enums;

/** open: a room exists and passes are issued; live: someone is connected; ended/expired: closed for good. */
enum InterviewSessionStatus: string
{
    case Open = 'open';
    case Live = 'live';
    case Ended = 'ended';
    case Expired = 'expired';

    public function isOpen(): bool
    {
        return $this === self::Open || $this === self::Live;
    }
}
