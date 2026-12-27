<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Day and time calculations. */
class WorkTime
{
    /** Counts Monday to Friday, both ends included. */
    public static function workingDays(string $from, string $to): int
    {
        $days = 0;
        for ($day = CarbonImmutable::parse($from), $end = CarbonImmutable::parse($to); $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $days += $day->isWeekday() ? 1 : 0;
        }

        return $days;
    }

    public static function minutesBetween(string $from, string $to): int
    {
        $minutes = fn (string $time) => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);

        return max(0, $minutes($to) - $minutes($from));
    }

    public static function hours(int $minutes): string
    {
        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
