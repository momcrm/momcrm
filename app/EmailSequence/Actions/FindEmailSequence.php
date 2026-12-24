<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceCollection;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\EmailSequence\Properties\Id;
use App\EmailSequence\Properties\Name;
use App\EmailSequence\Properties\Status;
use App\EmailSequence\Properties\TeamId;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Builder;

final class FindEmailSequence
{
    /**
     * Whichever team it is in, for the queue and the scheduler, which act
     * for no team member.
     */
    public static function byId(?string $id): EmailSequence
    {
        if ($id === null) {
            return EmailSequence::new();
        }

        return EmailSequence::fromEloquentModel(self::query()->whereKey($id)->first());
    }

    public static function byIdForTeam(?string $id, ?string $teamId): EmailSequence
    {
        if ($id === null || $teamId === null) {
            return EmailSequence::new();
        }

        return EmailSequence::fromEloquentModel(
            self::query()->where(TeamId::getDatabaseTableColumnName(), $teamId)->whereKey($id)->first(),
        );
    }

    /**
     * The team's sequences by name.
     */
    public static function listForTeam(string $teamId): EmailSequenceCollection
    {
        return EmailSequence::collect(
            self::query()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->orderBy(Name::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    /**
     * Every team's sequences that are on.
     *
     * @return list<string>
     */
    public static function activeIds(): array
    {
        return Types::stringList(
            self::query()
                ->where(Status::getDatabaseTableColumnName(), EmailSequenceStatusEnum::Active->value)
                ->orderBy(Id::getDatabaseTableColumnName())
                ->pluck(Id::getDatabaseTableColumnName())
                ->all(),
        );
    }

    /**
     * @return Builder<EmailSequenceEloquentModel>
     */
    private static function query(): Builder
    {
        return EmailSequenceEloquentModel::query()->withoutGlobalScopes();
    }
}
