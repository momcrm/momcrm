<?php

declare(strict_types=1);

namespace App\AuditLog\Actions;

use App\AuditLog\Contracts\Auditable;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Changes what a record is linked to through a link table (a group's members,
 * a ticket's labels) and records the change against that record. The link
 * table's own rows fire no model events.
 */
final class SyncAuditedRelation
{
    /**
     * Gives the record exactly these links, as sync() does.
     *
     * @param  BelongsToMany<covariant Model, covariant Model>  $relation
     * @param  array<array-key, mixed>  $ids  ids, or id => link attributes
     * @param  string  $field  the name the links are recorded under
     * @param  string|null  $pivotColumn  a link attribute to record with each id, such as a member's role
     */
    public static function to(BelongsToMany $relation, array $ids, string $field, ?string $pivotColumn = null): void
    {
        self::recording($relation, $field, $pivotColumn, fn () => $relation->sync($ids));
    }

    /**
     * Adds these links and keeps the others, as syncWithoutDetaching() does.
     *
     * @param  BelongsToMany<covariant Model, covariant Model>  $relation
     * @param  array<array-key, mixed>  $ids
     */
    public static function adding(BelongsToMany $relation, array $ids, string $field, ?string $pivotColumn = null): void
    {
        self::recording($relation, $field, $pivotColumn, fn () => $relation->syncWithoutDetaching($ids));
    }

    /**
     * Takes these links away.
     *
     * @param  BelongsToMany<covariant Model, covariant Model>  $relation
     * @param  list<string>  $ids
     */
    public static function removing(BelongsToMany $relation, array $ids, string $field, ?string $pivotColumn = null): void
    {
        self::recording($relation, $field, $pivotColumn, fn () => $relation->detach($ids));
    }

    /**
     * @param  BelongsToMany<covariant Model, covariant Model>  $relation
     * @param  callable(): mixed  $change
     */
    private static function recording(BelongsToMany $relation, string $field, ?string $pivotColumn, callable $change): void
    {
        $before = self::links($relation, $pivotColumn);

        $change();

        $owner = $relation->getParent();

        if ($owner instanceof Auditable) {
            RecordAudit::ofValues($owner, [$field => $before], [$field => self::links($relation, $pivotColumn)]);
        }
    }

    /**
     * The linked ids in a steady order, or id => link attribute.
     *
     * @param  BelongsToMany<covariant Model, covariant Model>  $relation
     * @return array<array-key, mixed>
     */
    private static function links(BelongsToMany $relation, ?string $pivotColumn): array
    {
        $query = $relation->newPivotQuery();
        $related = $relation->getRelatedPivotKeyName();

        if ($pivotColumn === null) {
            $ids = Types::stringList($query->pluck($related));
            sort($ids);

            return $ids;
        }

        $links = $query->pluck($pivotColumn, $related)->all();
        ksort($links);

        return $links;
    }
}
