<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Support\Str;

/**
 * Lets a query look for an id that is not a UUID and find nothing, the way a
 * missing record is found everywhere else.
 *
 * PostgreSQL refuses to compare a uuid column with text that is not a UUID,
 * so an empty id (what a data object gives for one it does not have) or an
 * id typed into an address would end the request with an error. Such a value
 * is compared as text instead: it matches no row, and "is not" matches every
 * row. Only columns named `id` or ending in `_id` are treated this way, and
 * only when the value is not a UUID, so every ordinary look-up is unchanged
 * and still uses its index.
 */
final class PostgresQueryGrammar extends PostgresGrammar
{
    /**
     * @param  array{column: mixed, operator: string, value: mixed}  $where
     */
    protected function whereBasic(Builder $query, $where): string
    {
        $column = self::idColumn($where['column']);

        if ($column !== null && in_array($where['operator'], ['=', '!=', '<>'], true) && self::isNotAnId($where['value'])) {
            return $this->wrap($column).'::text '.$where['operator'].' '.$this->parameter($where['value']);
        }

        return parent::whereBasic($query, $where);
    }

    /**
     * @param  array{column: mixed, values: array<array-key, mixed>}  $where
     */
    protected function whereIn(Builder $query, $where): string
    {
        $column = self::idColumn($where['column']);

        if ($column !== null && array_any($where['values'], self::isNotAnId(...))) {
            return $this->wrap($column).'::text in ('.$this->parameterize($where['values']).')';
        }

        return parent::whereIn($query, $where);
    }

    /**
     * @param  array{column: mixed, values: array<array-key, mixed>}  $where
     */
    protected function whereNotIn(Builder $query, $where): string
    {
        $column = self::idColumn($where['column']);

        if ($column !== null && array_any($where['values'], self::isNotAnId(...))) {
            return $this->wrap($column).'::text not in ('.$this->parameterize($where['values']).')';
        }

        return parent::whereNotIn($query, $where);
    }

    /**
     * The column when it is one that holds ids: `id`, or a name ending in
     * `_id`, with or without its table. A path into a JSON column is not.
     */
    private static function idColumn(mixed $column): ?string
    {
        if (! is_string($column) || str_contains($column, '->')) {
            return null;
        }

        $name = Str::afterLast($column, '.');

        return $name === 'id' || str_ends_with($name, '_id') ? $column : null;
    }

    private static function isNotAnId(mixed $value): bool
    {
        return is_string($value) && ! Str::isUuid($value);
    }
}
