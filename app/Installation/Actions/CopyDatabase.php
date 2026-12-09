<?php

declare(strict_types=1);

namespace App\Installation\Actions;

use Closure;
use Illuminate\Database\Connection;

/**
 * Copies every row of one database into another that already has the same
 * tables, for moving an install from MySQL to PostgreSQL. The source is only
 * read.
 *
 * It all happens in one transaction on the target, so a copy that stops
 * halfway leaves nothing behind. Tables are copied in any order: the target's
 * foreign keys wait until every row is in, and are then all checked.
 */
final class CopyDatabase
{
    /**
     * Tables whose rows belong to the database they are in: the target keeps
     * its own record of the migrations it ran, and a cache is rebuilt.
     *
     * @var list<string>
     */
    private const array LEFT_OUT = ['migrations', 'cache', 'cache_locks'];

    /**
     * PostgreSQL takes at most 65,535 values in one statement.
     */
    private const int VALUES_PER_INSERT = 30000;

    private const int ROWS_PER_INSERT = 500;

    /**
     * @param  ?Closure(string, int): void  $copied  Told each table's name and how many rows it had, as it is finished.
     * @return array<string, int> How many rows were copied, by table.
     */
    public static function run(Connection $source, Connection $target, ?Closure $copied = null): array
    {
        $tables = array_values(array_diff(
            array_intersect(self::tablesOf($target), self::tablesOf($source)),
            self::LEFT_OUT,
        ));

        if ($tables === []) {
            return [];
        }

        return $target->transaction(function () use ($source, $target, $tables, $copied): array {
            $wrap = $target->getQueryGrammar()->wrapTable(...);
            $foreignKeys = self::foreignKeysOf($target, $tables);

            foreach ($foreignKeys as [$table, $name]) {
                $target->statement('alter table '.$wrap($table).' alter constraint '.$target->getQueryGrammar()->wrap($name).' deferrable initially deferred');
            }

            // A migration may have put rows of its own in a table; the source's rows replace them.
            $target->statement('truncate table '.implode(', ', array_map($wrap, $tables)).' restart identity cascade');

            $rows = [];

            foreach ($tables as $table) {
                $rows[$table] = self::copyTable($source, $target, $table);

                if ($copied !== null) {
                    $copied($table, $rows[$table]);
                }
            }

            // Checks every foreign key now, so they can go back to being checked row by row.
            $target->statement('set constraints all immediate');

            foreach ($foreignKeys as [$table, $name]) {
                $target->statement('alter table '.$wrap($table).' alter constraint '.$target->getQueryGrammar()->wrap($name).' not deferrable');
            }

            return $rows;
        });
    }

    /**
     * @return list<string>
     */
    private static function tablesOf(Connection $connection): array
    {
        $schema = $connection->getSchemaBuilder();

        return $schema->getTableListing($schema->getCurrentSchemaName(), schemaQualified: false);
    }

    /**
     * @param  list<string>  $tables
     * @return list<array{string, string}> Each foreign key's table and name.
     */
    private static function foreignKeysOf(Connection $target, array $tables): array
    {
        $foreignKeys = [];

        foreach ($tables as $table) {
            foreach ($target->getSchemaBuilder()->getForeignKeys($table) as $foreignKey) {
                if (is_string($foreignKey['name'])) {
                    $foreignKeys[] = [$table, $foreignKey['name']];
                }
            }
        }

        return $foreignKeys;
    }

    private static function copyTable(Connection $source, Connection $target, string $table): int
    {
        $sourceColumns = array_column($source->getSchemaBuilder()->getColumns($table), 'name');
        $types = [];
        $counters = [];

        foreach ($target->getSchemaBuilder()->getColumns($table) as $column) {
            // A column the database works out itself cannot be written to.
            if ($column['generation'] === null && in_array($column['name'], $sourceColumns, true)) {
                $types[$column['name']] = $column['type_name'];
            }

            if ($column['auto_increment']) {
                $counters[] = $column['name'];
            }
        }

        if ($types === []) {
            return 0;
        }

        $perInsert = max(1, min(self::ROWS_PER_INSERT, intdiv(self::VALUES_PER_INSERT, count($types))));
        $count = 0;

        $source->table($table)->select(array_keys($types))->cursor()
            ->chunk($perInsert)
            ->each(function (iterable $rows) use ($target, $table, $types, &$count): void {
                $values = [];

                foreach ($rows as $row) {
                    $values[] = self::valuesFor((array) $row, $types);
                }

                $target->table($table)->insert($values);
                $count += count($values);
            });

        foreach ($counters as $column) {
            self::moveCounterPastRows($target, $table, $column);
        }

        return $count;
    }

    /**
     * A row as PostgreSQL will take it. Text loses the NUL bytes MySQL allows
     * and PostgreSQL refuses, and an id column holding '' holds nothing.
     *
     * @param  array<array-key, mixed>  $row
     * @param  array<string, string>  $types  The target's type for each column to copy.
     * @return array<string, mixed>
     */
    private static function valuesFor(array $row, array $types): array
    {
        $values = [];

        foreach ($types as $column => $type) {
            $value = $row[$column] ?? null;

            if (is_string($value)) {
                $value = match (true) {
                    $type === 'bytea' => $value,
                    $type === 'uuid' && $value === '' => null,
                    default => str_replace("\0", '', $value),
                };
            }

            $values[$column] = $value;
        }

        return $values;
    }

    /**
     * A numbered column counts on from its highest number, not from 1 again.
     */
    private static function moveCounterPastRows(Connection $target, string $table, string $column): void
    {
        $grammar = $target->getQueryGrammar();
        $highest = '(select max('.$grammar->wrap($column).') from '.$grammar->wrapTable($table).')';

        $target->select(
            "select setval(pg_get_serial_sequence(?, ?), coalesce({$highest}, 1), {$highest} is not null)",
            [$grammar->wrapTable($table), $column],
        );
    }
}
