<?php

namespace App\Enums;

/** A named panelist's part in a Marthire room interview. The scheduler is host by default. */
enum InterviewPanelRole: string
{
    case Host = 'host';
    case Interviewer = 'interviewer';
    case Observer = 'observer';

    public function label(): string
    {
        return match ($this) {
            self::Host => 'Host',
            self::Interviewer => 'Interviewer',
            self::Observer => 'Observer',
        };
    }
}
