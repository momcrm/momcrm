<?php

declare(strict_types=1);

namespace App\Segment\Actions;

use App\Segment\Properties\Id;
use App\Segment\Properties\Name;
use App\Segment\Properties\TeamId;
use App\Segment\Segment;
use App\Segment\SegmentCollection;
use App\Segment\SegmentEloquentModel;
use Illuminate\Database\Eloquent\Builder;

final class FindSegment
{
    public static function byIdForTeam(?string $id, ?string $teamId): Segment
    {
        if ($id === null || $teamId === null) {
            return Segment::new();
        }

        return Segment::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * The team's segments by name.
     */
    public static function listForTeam(string $teamId): SegmentCollection
    {
        return Segment::collect(
            self::query($teamId)->orderBy(Name::getDatabaseTableColumnName())->orderBy(Id::getDatabaseTableColumnName())->get()->all(),
            'fromEloquentModel',
        );
    }

    /**
     * @return Builder<SegmentEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return SegmentEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
