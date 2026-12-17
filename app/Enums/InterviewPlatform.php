<?php

namespace App\Enums;

enum InterviewPlatform: string
{
    case GoogleMeet = 'google_meet';
    case Zoom = 'zoom';
    case MicrosoftTeams = 'microsoft_teams';
    case Other = 'other';
    case Marthire = 'marthire';

    public function label(): string
    {
        return match ($this) {
            self::GoogleMeet => 'Google Meet',
            self::Zoom => 'Zoom',
            self::MicrosoftTeams => 'Microsoft Teams',
            self::Other => 'Other',
            self::Marthire => 'Marthire Interview Room',
        };
    }

    /** The built-in video room: Marthire issues the link, so the organizer does not paste one. */
    public function isBuiltInRoom(): bool
    {
        return $this === self::Marthire;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
