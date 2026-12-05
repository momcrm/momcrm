<?php

declare(strict_types=1);

namespace App\SlaPolicy;

use App\Holiday\Actions\FindHoliday;
use App\SlaPolicy\Actions\FindSlaPolicy;
use App\Ticket\Properties\CustomerId;
use App\Ticket\Properties\ParentId;
use App\Ticket\Properties\PriorityId;
use App\Ticket\TicketEloquentModel;
use App\WorkSchedule\Actions\FindWorkSchedule;
use Carbon\CarbonImmutable;

/**
 * Sets a ticket's SLA deadlines from its company's policy and its priority,
 * counted from when it was raised. A ticket without a company, a subtask, or
 * a priority the policy doesn't time has no deadline. Saving is left to the
 * caller.
 */
final class TicketSla
{
    /** The columns that decide a ticket's deadlines. */
    public const array TIMED_BY = ['priority_id', 'customer_id', 'parent_id'];

    /** Holidays further ahead than this don't move a deadline. */
    private const int HOLIDAY_DAYS = 400;

    public static function apply(TicketEloquentModel $ticket): void
    {
        $priorityId = $ticket->getAttribute(PriorityId::getDatabaseTableColumnName());
        $customerId = $ticket->getAttribute(CustomerId::getDatabaseTableColumnName());
        $policy = is_string($customerId) && $ticket->getAttribute(ParentId::getDatabaseTableColumnName()) === null
            ? FindSlaPolicy::forCustomer($ticket->team_id, $customerId)
            : SlaPolicy::new();
        $targets = $policy->isNotNull()
            ? $policy->getTargets()->forPriority(is_string($priorityId) ? $priorityId : null)
            : ['response' => null, 'resolution' => null];
        $timed = $targets['response'] !== null || $targets['resolution'] !== null;
        $from = $ticket->created_at ?? CarbonImmutable::now();

        $ticket->setAttribute('sla_policy_id', $timed ? $policy->getId()->toString() : null);
        $ticket->setAttribute('response_due_at', $timed ? self::due($policy, $from, $targets['response']) : null);
        $ticket->setAttribute('resolution_due_at', $timed ? self::due($policy, $from, $targets['resolution']) : null);
        $ticket->setAttribute('response_warned_at', null);
        $ticket->setAttribute('resolution_warned_at', null);
    }

    /**
     * When a target of so many working minutes runs out, counted from a moment.
     */
    public static function due(SlaPolicy $policy, CarbonImmutable $from, ?int $minutes): ?CarbonImmutable
    {
        if ($minutes === null) {
            return null;
        }

        $teamId = $policy->getTeamId()->toString();
        $schedule = FindWorkSchedule::byIdForTeam($policy->getWorkScheduleId()->toNullableString(), $teamId);
        $timezone = $policy->getTimezone()->toNullableString() ?? 'UTC';

        if ($schedule->isNull()) {
            return SlaClock::addMinutes($from, $minutes, null, $timezone);
        }

        $start = $from->setTimezone($timezone)->subDay();
        $holidays = [];

        foreach (FindHoliday::betweenForTeam($teamId, $start->toDateString(), $start->addDays(self::HOLIDAY_DAYS)->toDateString()) as $holiday) {
            $date = $holiday->getDate()->toNullableCarbon()?->toDateString();

            if ($date !== null) {
                $holidays[] = $date;
            }
        }

        return SlaClock::addMinutes($from, $minutes, $schedule->getDays()->toDays(), $timezone, $holidays);
    }
}
