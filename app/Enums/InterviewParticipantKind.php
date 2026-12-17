<?php

namespace App\Enums;

enum InterviewParticipantKind: string
{
    case Candidate = 'candidate';
    case Panelist = 'panelist';
    case Moderator = 'moderator';
    case Agent = 'agent';

    /** The one-letter identity prefix the room UI uses to tell people apart, e.g. c_01J… */
    public function identityPrefix(): string
    {
        return match ($this) {
            self::Candidate => 'c',
            self::Panelist => 'p',
            self::Moderator => 'm',
            self::Agent => 'agent',
        };
    }
}
