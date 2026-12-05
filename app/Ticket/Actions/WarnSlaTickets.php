<?php

declare(strict_types=1);

namespace App\Ticket\Actions;

use App\Inbox\Actions\NotifyTicketWatchers;
use App\Team\Actions\FindTeam;
use App\Ticket\Notifications\TicketSlaDueSoonNotification;
use App\Ticket\Properties\ArchivedAt;
use App\Ticket\Properties\FirstRespondedAt;
use App\Ticket\Properties\ResolutionDueAt;
use App\Ticket\Properties\ResponseDueAt;
use App\Ticket\Properties\StatusId;
use App\Ticket\Properties\TeamId;
use App\Ticket\TicketEloquentModel;
use App\Ticket\TicketStatusCategoryEnum;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * Warns about open tickets whose SLA response or resolution runs out within
 * the next half hour, or already has without a warning: the assignee, or the
 * people who should pick the ticket up while nobody is assigned. Each
 * deadline is warned about once. Runs every few minutes.
 */
final class WarnSlaTickets
{
    public const int WARN_MINUTES = 30;

    /**
     * @return int how many warnings were sent
     */
    public static function run(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();

        return self::warn($now, ResponseDueAt::getDatabaseTableColumnName(), 'response_warned_at', FirstRespondedAt::getDatabaseTableColumnName())
            + self::warn($now, ResolutionDueAt::getDatabaseTableColumnName(), 'resolution_warned_at', null);
    }

    private static function warn(CarbonImmutable $now, string $dueColumn, string $warnedColumn, ?string $metColumn): int
    {
        $tickets = TicketEloquentModel::query()
            ->withoutGlobalScopes()
            ->whereNotIn(TeamId::getDatabaseTableColumnName(), FindTeam::suspendedIds())
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->whereIn(StatusId::getDatabaseTableColumnName(), TicketStatusCategoryEnum::Open->statusIds())
            ->whereNull($warnedColumn)
            ->where($dueColumn, '<=', $now->addMinutes(self::WARN_MINUTES))
            ->when($metColumn, fn (Builder $query, string $column) => $query->whereNull($column))
            ->get();

        foreach ($tickets as $ticket) {
            $due = $ticket->getAttribute($dueColumn);
            $late = $due instanceof CarbonImmutable && $due->lessThanOrEqualTo($now);
            $message = match (true) {
                $metColumn !== null && $late => __('SLA response overdue'),
                $metColumn !== null => __('SLA response due soon'),
                $late => __('SLA resolution overdue'),
                default => __('SLA resolution due soon'),
            };

            $recipients = $ticket->assignee_id !== null
                ? UserEloquentModel::query()->whereKey($ticket->assignee_id)->get()
                : NotifyTicketWatchers::pickers($ticket);

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new TicketSlaDueSoonNotification($ticket, $message));
            }

            TicketEloquentModel::query()->withoutGlobalScopes()->whereKey($ticket->id)->update([$warnedColumn => $now]);
        }

        return $tickets->count();
    }
}
