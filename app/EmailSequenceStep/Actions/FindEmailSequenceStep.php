<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Actions;

use App\EmailSequenceStep\EmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStepCollection;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\EmailSequenceStep\Properties\ConditionStepId;
use App\EmailSequenceStep\Properties\Id;
use App\EmailSequenceStep\Properties\Position;
use App\EmailSequenceStep\Properties\SequenceId;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds the steps of sequences. Whoever asks has found the sequence first,
 * which is what says whose it is.
 */
final class FindEmailSequenceStep
{
    public static function byIdForSequence(?string $id, string $sequenceId): EmailSequenceStep
    {
        if ($id === null) {
            return EmailSequenceStep::new();
        }

        return EmailSequenceStep::fromEloquentModel(self::ofSequence($sequenceId)->whereKey($id)->first());
    }

    /**
     * A sequence's steps in the order people get them.
     */
    public static function listForSequence(string $sequenceId): EmailSequenceStepCollection
    {
        return EmailSequenceStep::collect(
            self::ofSequence($sequenceId)
                ->orderBy(Position::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    public static function countForSequence(string $sequenceId): int
    {
        return self::ofSequence($sequenceId)->count();
    }

    /**
     * Whether another step is only sent to people who opened this one, or
     * followed a link in it, or did not.
     */
    public static function isDependedOn(string $stepId): bool
    {
        return EmailSequenceStepEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(ConditionStepId::getDatabaseTableColumnName(), $stepId)
            ->exists();
    }

    /**
     * How many steps each of these sequences has. One with none is left out.
     *
     * @param  list<string>  $sequenceIds
     * @return array<string, int>
     */
    public static function countsForSequences(array $sequenceIds): array
    {
        if ($sequenceIds === []) {
            return [];
        }

        $counts = [];
        $rows = EmailSequenceStepEloquentModel::query()
            ->withoutGlobalScopes()
            ->toBase()
            ->whereIn(SequenceId::getDatabaseTableColumnName(), $sequenceIds)
            ->groupBy(SequenceId::getDatabaseTableColumnName())
            ->select(SequenceId::getDatabaseTableColumnName())
            ->selectRaw('COUNT(*) AS steps')
            ->get();

        foreach ($rows as $row) {
            $row = (array) $row;
            $counts[Types::string($row[SequenceId::getDatabaseTableColumnName()])] = Types::intOrZero($row['steps']);
        }

        return $counts;
    }

    /**
     * @return Builder<EmailSequenceStepEloquentModel>
     */
    private static function ofSequence(string $sequenceId): Builder
    {
        return EmailSequenceStepEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(SequenceId::getDatabaseTableColumnName(), $sequenceId);
    }
}
