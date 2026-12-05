<?php

declare(strict_types=1);

use App\SlaPolicy\SlaClock;
use Carbon\CarbonImmutable;

function slaWeekdays(string $startsAt, string $endsAt): array
{
    $day = ['starts_at' => $startsAt, 'ends_at' => $endsAt, 'break_minutes' => 0];

    return ['mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => $day, 'fri' => $day, 'sat' => null, 'sun' => null];
}

it('counts straight through without working hours', function (): void {
    $due = SlaClock::addMinutes(CarbonImmutable::parse('2026-12-04 16:00:00', 'UTC'), 120, null, 'Australia/Sydney');

    expect($due->toIso8601String())->toBe('2026-12-04T18:00:00+00:00');
});

it('counts only working hours, in the policy time zone', function (): void {
    // Friday 4pm in Sydney (UTC+11 in summer), two hours: one on Friday, one on Monday.
    $from = CarbonImmutable::parse('2026-12-04 16:00:00', 'Australia/Sydney');

    $due = SlaClock::addMinutes($from, 120, slaWeekdays('09:00', '17:00'), 'Australia/Sydney');

    expect($due->setTimezone('Australia/Sydney')->format('D Y-m-d H:i'))->toBe('Mon 2026-12-07 10:00')
        ->and($due->timezone->getName())->toBe('UTC');
});

it('starts the clock when the day opens', function (): void {
    $from = CarbonImmutable::parse('2026-12-07 06:30:00', 'UTC');

    expect(SlaClock::addMinutes($from, 30, slaWeekdays('09:00', '17:00'), 'UTC')->format('Y-m-d H:i'))->toBe('2026-12-07 09:30');
});

it('skips holidays', function (): void {
    $from = CarbonImmutable::parse('2026-12-24 16:00:00', 'UTC');

    $due = SlaClock::addMinutes($from, 120, slaWeekdays('09:00', '17:00'), 'UTC', ['2026-12-25']);

    expect($due->format('D Y-m-d H:i'))->toBe('Mon 2026-12-28 10:00');
});

it('keeps counting through a night shift past midnight', function (): void {
    // Monday's shift runs 10pm to 6am; 1am Tuesday is still in it.
    $from = CarbonImmutable::parse('2026-12-08 01:00:00', 'UTC');

    $due = SlaClock::addMinutes($from, 60, slaWeekdays('22:00', '06:00'), 'UTC');

    expect($due->format('Y-m-d H:i'))->toBe('2026-12-08 02:00');
});
