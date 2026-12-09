<?php

declare(strict_types=1);

namespace App\Shared\Calculations;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Works out a list's footer figures over every row its query matches, in one
 * query. Each figure is asked for by column id.
 */
final class CalculateColumns
{
    /**
     * @param  EloquentBuilder<covariant Model>|Builder  $query
     * @param  array<string, array{CalculatedColumn, ColumnCalculationEnum}>  $calculations  By column id.
     * @return array<string, int|float|string|null> By column id: a count, a percentage, a number, or a day as YYYY-MM-DD.
     */
    public static function over(EloquentBuilder|Builder $query, array $calculations): array
    {
        if ($calculations === []) {
            return [];
        }

        $select = DB::query()->fromSub($query, 'calculated')->selectRaw('count(*) as total');
        $bindings = [];

        foreach (array_values($calculations) as $index => [$column, $calculation]) {
            [$sql, $sqlBindings] = self::aggregate($column, $calculation);
            $select->selectSub($sql, 'c'.$index);
            array_push($bindings, ...$sqlBindings);
        }

        // The aggregates were added as raw SQL, so their bindings follow them, in order.
        $row = (array) $select->addBinding($bindings, 'select')->first();
        $total = (int) self::number($row['total'] ?? null);
        $values = [];

        foreach (array_keys($calculations) as $index => $columnId) {
            [$column, $calculation] = $calculations[$columnId];
            $values[$columnId] = self::result($row['c'.$index] ?? null, $column, $calculation, $total);
        }

        return $values;
    }

    /**
     * @return array{literal-string, list<string>}
     */
    private static function aggregate(CalculatedColumn $column, ColumnCalculationEnum $calculation): array
    {
        // Text is read as text whatever its column holds, so an id column can be compared with '' too.
        $expression = $column->kind === ColumnKindEnum::Text ? "cast({$column->expression} as text)" : $column->expression;
        $isEmpty = $column->kind === ColumnKindEnum::Text
            ? "({$expression} is null or {$expression} = '')"
            : "({$expression} is null)";
        $emptyBindings = $column->kind === ColumnKindEnum::Text ? [...$column->bindings, ...$column->bindings] : $column->bindings;

        return match ($calculation) {
            ColumnCalculationEnum::CountAll => ['count(*)', []],
            // A yes-or-no column holds a value only when it is ticked.
            ColumnCalculationEnum::CountEmpty, ColumnCalculationEnum::PercentEmpty, ColumnCalculationEnum::CountFalse => ["sum(case when {$isEmpty} then 1 else 0 end)", $emptyBindings],
            ColumnCalculationEnum::CountNotEmpty, ColumnCalculationEnum::PercentNotEmpty, ColumnCalculationEnum::CountTrue => ["sum(case when {$isEmpty} then 0 else 1 end)", $emptyBindings],
            ColumnCalculationEnum::CountUnique => $column->kind === ColumnKindEnum::Text
                ? ["count(distinct nullif({$expression}, ''))", $column->bindings]
                : ["count(distinct {$expression})", $column->bindings],
            ColumnCalculationEnum::Sum => ["sum({$expression})", $column->bindings],
            ColumnCalculationEnum::Average => ["avg({$expression})", $column->bindings],
            ColumnCalculationEnum::Min, ColumnCalculationEnum::Earliest => ["min({$expression})", $column->bindings],
            ColumnCalculationEnum::Max, ColumnCalculationEnum::Latest => ["max({$expression})", $column->bindings],
        };
    }

    private static function result(mixed $value, CalculatedColumn $column, ColumnCalculationEnum $calculation, int $total): int|float|string|null
    {
        $number = self::number($value);

        return match ($calculation) {
            ColumnCalculationEnum::CountAll, ColumnCalculationEnum::CountEmpty, ColumnCalculationEnum::CountNotEmpty, ColumnCalculationEnum::CountUnique, ColumnCalculationEnum::CountTrue, ColumnCalculationEnum::CountFalse => (int) $number,
            ColumnCalculationEnum::PercentEmpty, ColumnCalculationEnum::PercentNotEmpty => $total === 0 ? 0 : round((float) $number / $total * 100, 1),
            ColumnCalculationEnum::Earliest, ColumnCalculationEnum::Latest => is_string($value) ? substr($value, 0, 10) : null,
            default => $number === null ? null : round($number, 2),
        };
    }

    /**
     * A figure as the database returned it, which can be a number or a
     * numeric string depending on the driver; null when there is none.
     */
    private static function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
