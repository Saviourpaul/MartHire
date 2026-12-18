<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The timezones people can choose from: PHP's own identifiers, grouped by
 * region and labelled with their current UTC offset (which follows daylight
 * saving, so it is worked out at render time).
 */
class TimezoneOptions
{
    /** @return array<string, array<string, string>> region => [identifier => label] */
    public static function grouped(): array
    {
        $now = new DateTimeImmutable('now');
        $groups = [];

        foreach (DateTimeZone::listIdentifiers() as $identifier) {
            $offset = self::offset((new DateTimeZone($identifier))->getOffset($now));

            if ($identifier === 'UTC') {
                $groups['UTC']['UTC'] = "UTC ({$offset})";

                continue;
            }

            [$region, $place] = explode('/', $identifier, 2);
            $groups[$region][$identifier] = str_replace(['/', '_'], [' / ', ' '], $place)." ({$offset})";
        }

        // UTC first, then regions alphabetically.
        $utc = ['UTC' => $groups['UTC'] ?? []];
        unset($groups['UTC']);
        ksort($groups);

        return $utc + $groups;
    }

    private static function offset(int $seconds): string
    {
        $sign = $seconds < 0 ? '−' : '+';
        $seconds = abs($seconds);

        return sprintf('UTC%s%02d:%02d', $sign, intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
    }
}
