<?php

declare(strict_types=1);

namespace App\SlaPolicy;

use App\WorkSchedule\WorkScheduleDays;
use Carbon\CarbonImmutable;

/**
 * Counts an SLA's minutes forward from a moment: straight through when there
 * are no working hours, or only through each working day's hours in the
 * policy's time zone, skipping days off and holidays. Breaks don't stop it.
 *
 * @phpstan-import-type Day from WorkScheduleDays
 */
final class SlaClock
{
    /** How far ahead to look for working time before giving up. */
    private const int MAX_DAYS = 400;

    /**
     * @param  array<string, Day|null>|null  $days  null to count around the clock
     * @param  list<string>  $holidays  dates as YYYY-MM-DD, in the policy's time zone
     */
    public static function addMinutes(CarbonImmutable $from, int $minutes, ?array $days, string $timezone, array $holidays = []): CarbonImmutable
    {
        if ($days === null || array_filter($days) === []) {
            return $from->addMinutes($minutes)->utc();
        }

        $holidaySet = array_flip($holidays);
        $cursor = $from->setTimezone($timezone);
        $remaining = $minutes;

        // Start a day early: the day before may be a night shift still running.
        $date = $cursor->startOfDay()->subDay();

        for ($i = 0; $i < self::MAX_DAYS; $i++, $date = $date->addDay()) {
            $day = WorkScheduleDays::forDate($days, $date);

            if ($day === null || isset($holidaySet[$date->toDateString()])) {
                continue;
            }

            [$hour, $minute] = array_map(intval(...), explode(':', $day['starts_at']));
            $start = $date->setTime($hour, $minute);
            $end = $start->addMinutes(WorkScheduleDays::spanMinutes($day));
            $begin = $cursor->greaterThan($start) ? $cursor : $start;

            if ($begin->greaterThanOrEqualTo($end)) {
                continue;
            }

            $available = (int) $begin->diffInMinutes($end);

            if ($remaining <= $available) {
                return $begin->addMinutes($remaining)->utc();
            }

            $remaining -= $available;
            $cursor = $end;
        }

        return $from->addMinutes($minutes)->utc();
    }
}
