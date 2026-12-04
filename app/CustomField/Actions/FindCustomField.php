<?php

declare(strict_types=1);

namespace App\CustomField\Actions;

use App\CustomField\CustomField;
use App\CustomField\CustomFieldCollection;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\Properties\ArchivedAt;
use App\CustomField\Properties\Name;
use App\CustomField\Properties\ObjectId;
use App\CustomField\Properties\Position;
use App\CustomField\Properties\Target;
use App\CustomField\Properties\TeamId;
use App\Shared\RequestMemo;

final class FindCustomField
{
    /**
     * A team's fields on one kind of record, in order: a built-in kind, or
     * the records of one custom object. Archived fields are left out unless
     * asked for. Read once per request.
     */
    public static function listForTeam(string $teamId, CustomFieldTargetEnum $target, bool $withArchived = false, ?string $objectId = null): CustomFieldCollection
    {
        $fields = RequestMemo::remember("custom-fields.{$teamId}.{$target->value}.{$objectId}", fn (): CustomFieldCollection => CustomField::collect(
            CustomFieldEloquentModel::query()
                ->withoutGlobalScopes()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->where(Target::getDatabaseTableColumnName(), $target->value)
                ->where(ObjectId::getDatabaseTableColumnName(), $objectId)
                ->orderBy(Position::getDatabaseTableColumnName())
                ->orderBy(Name::getDatabaseTableColumnName())
                ->get()
                ->all(),
            'fromEloquentModel',
        ));

        return $withArchived ? $fields : $fields->filter(fn (CustomField $field): bool => ! $field->isArchived())->values();
    }

    /**
     * Every field of a team, on any kind of record, archived or not, in
     * order. Read once per request.
     */
    public static function allForTeam(string $teamId): CustomFieldCollection
    {
        return RequestMemo::remember("custom-fields.{$teamId}.all", fn (): CustomFieldCollection => CustomField::collect(
            CustomFieldEloquentModel::query()
                ->withoutGlobalScopes()
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->orderBy(Position::getDatabaseTableColumnName())
                ->orderBy(Name::getDatabaseTableColumnName())
                ->get()
                ->all(),
            'fromEloquentModel',
        ));
    }

    /**
     * The link a junction link's other end skips through to: another live
     * link on the same custom object that points at records of an object.
     * Empty for a plain link, and when the link it named no longer fits.
     */
    public static function junctionTarget(CustomField $field): CustomField
    {
        $id = $field->getJunctionFieldId()->toNullableString();

        return self::junctionCandidates($field)->first(fn (CustomField $other): bool => $other->getId()->toString() === $id);
    }

    /**
     * The links a link's other end could skip through to, making its object
     * a junction: the other live links on the same custom object that point
     * at records of an object. None for a field that is not such a link
     * itself.
     */
    public static function junctionCandidates(CustomField $field): CustomFieldCollection
    {
        $objectId = $field->getObjectId()->toNullableString();

        if ($objectId === null || $field->linkedObjectKey() === null) {
            return CustomFieldCollection::make([]);
        }

        return self::allForTeam($field->getTeamId()->toString())
            ->filter(fn (CustomField $other): bool => $other->getObjectId()->toNullableString() === $objectId
                && $other->getId()->toString() !== $field->getId()->toString()
                && ! $other->isArchived()
                && $other->linkedObjectKey() !== null)
            ->values();
    }

    /**
     * How many live custom fields each of a team's objects has, keyed by the
     * built-in kind ("ticket") or the custom object's id.
     *
     * @return array<string, int>
     */
    public static function countsForTeam(string $teamId): array
    {
        $counts = [];

        $rows = CustomFieldEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->get([Target::getDatabaseTableColumnName(), ObjectId::getDatabaseTableColumnName()]);

        foreach ($rows as $row) {
            $key = $row->object_id ?? $row->target;
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * The names of a team's live custom fields on each of its objects, in
     * order, keyed by the built-in kind ("ticket") or the custom object's id.
     * A field that links to another kind of record says which: a built-in
     * kind or a custom object's id. A link to a team member has none, as a
     * member is not an object.
     *
     * @return array<string, list<array{name: string, links_to: ?string}>>
     */
    public static function namesForTeam(string $teamId): array
    {
        $names = [];

        $rows = CustomFieldEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->orderBy(Position::getDatabaseTableColumnName())
            ->orderBy(Name::getDatabaseTableColumnName())
            ->get();

        foreach ($rows as $row) {
            $field = CustomField::fromEloquentModel($row);
            $relation = $field->getRelation()->toNullableEnum();

            $names[$field->getObjectId()->toNullableString() ?? $field->getTarget()->toEnum()->value][] = [
                'name' => $field->getName()->toString(),
                'links_to' => $relation === CustomFieldRelationEnum::Record
                    ? $field->getRelationObjectId()->toNullableString()
                    : $relation?->standardObject()?->value,
            ];
        }

        return $names;
    }

    /**
     * Drops what was read for a team earlier in this request, after its
     * fields change.
     */
    public static function forget(string $teamId): void
    {
        RequestMemo::forget("custom-fields.{$teamId}.");
    }

    /**
     * One of a team's fields by id, archived or not; empty if it isn't the team's.
     */
    public static function byIdForTeam(?string $id, string $teamId): CustomField
    {
        if ($id === null) {
            return CustomField::new();
        }

        $model = CustomFieldEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->find($id);

        return $model === null ? CustomField::new() : CustomField::fromEloquentModel($model);
    }
}
