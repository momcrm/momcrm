<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastCollection;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Properties\CreatedAt;
use App\EmailBroadcast\Properties\Id;
use App\EmailBroadcast\Properties\ScheduledAt;
use App\EmailBroadcast\Properties\Status;
use App\EmailBroadcast\Properties\TeamId;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Builder;

final class FindEmailBroadcast
{
    /**
     * Whichever team it is in, for the queue and the scheduler, which act
     * for no team member.
     */
    public static function byId(?string $id): EmailBroadcast
    {
        if ($id === null) {
            return EmailBroadcast::new();
        }

        return EmailBroadcast::fromEloquentModel(self::query()->whereKey($id)->first());
    }

    public static function byIdForTeam(?string $id, ?string $teamId): EmailBroadcast
    {
        if ($id === null || $teamId === null) {
            return EmailBroadcast::new();
        }

        return EmailBroadcast::fromEloquentModel(
            self::query()->where(TeamId::getDatabaseTableColumnName(), $teamId)->whereKey($id)->first(),
        );
    }

    /**
     * The team's broadcasts, the newest first.
     */
    public static function listForTeam(string $teamId): EmailBroadcastCollection
    {
        return EmailBroadcast::collect(
            self::query()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->orderByDesc(CreatedAt::getDatabaseTableColumnName())
                ->orderByDesc(Id::getDatabaseTableColumnName())
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    /**
     * Every team's scheduled broadcasts whose time has come, the earliest
     * first.
     *
     * @return list<string>
     */
    public static function dueIds(): array
    {
        return Types::stringList(
            self::query()
                ->where(Status::getDatabaseTableColumnName(), EmailBroadcastStatusEnum::Scheduled->value)
                ->where(ScheduledAt::getDatabaseTableColumnName(), '<=', now())
                ->orderBy(ScheduledAt::getDatabaseTableColumnName())
                ->pluck(Id::getDatabaseTableColumnName())
                ->all(),
        );
    }

    /**
     * Every team's broadcasts that are going out.
     *
     * @return list<string>
     */
    public static function sendingIds(): array
    {
        return Types::stringList(
            self::query()
                ->where(Status::getDatabaseTableColumnName(), EmailBroadcastStatusEnum::Sending->value)
                ->orderBy(Id::getDatabaseTableColumnName())
                ->pluck(Id::getDatabaseTableColumnName())
                ->all(),
        );
    }

    /**
     * @return Builder<EmailBroadcastEloquentModel>
     */
    private static function query(): Builder
    {
        return EmailBroadcastEloquentModel::query()->withoutGlobalScopes();
    }
}
