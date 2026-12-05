<?php

declare(strict_types=1);

namespace App\TimeEntry\Actions;

use App\TimeEntry\Properties\Id;
use App\TimeEntry\Properties\TeamId;
use App\TimeEntry\Properties\TicketId;
use App\TimeEntry\Properties\WorkedOn;
use App\TimeEntry\TimeEntry;
use App\TimeEntry\TimeEntryCollection;
use App\TimeEntry\TimeEntryEloquentModel;
use Illuminate\Database\Eloquent\Builder;

final class FindTimeEntry
{
    public static function byIdForTeam(?string $id, ?string $teamId): TimeEntry
    {
        if ($id === null || $teamId === null) {
            return TimeEntry::new();
        }

        return TimeEntry::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * The time logged on a ticket, the day it was done first, then the order
     * it was logged in.
     */
    public static function forTicket(string $ticketId, string $teamId): TimeEntryCollection
    {
        return TimeEntry::collect(
            self::query($teamId)
                ->where(TicketId::getDatabaseTableColumnName(), $ticketId)
                ->orderBy(WorkedOn::getDatabaseTableColumnName())
                ->orderBy('created_at')
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    /**
     * @return Builder<TimeEntryEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return TimeEntryEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
