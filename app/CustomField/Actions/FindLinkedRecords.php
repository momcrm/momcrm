<?php

declare(strict_types=1);

namespace App\CustomField\Actions;

use App\CustomField\CustomField;
use App\CustomField\CustomFieldDestination;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomField\Properties\ArchivedAt;
use App\CustomField\Properties\Name;
use App\CustomField\Properties\Position;
use App\CustomField\Properties\TeamId;
use App\CustomField\Properties\Type;
use App\CustomObject\Actions\FindCustomObject;
use App\CustomObject\CustomObject;
use App\CustomObject\CustomObjectCollection;
use App\Record\Record;
use App\Record\RecordCollection;
use App\Record\RecordEloquentModel;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The other end of record links: what points at a record through a
 * record-link custom field, such as the tickets whose "Vehicle" is this van.
 */
final class FindLinkedRecords
{
    public const int PER_GROUP = 10;

    /**
     * Every record that links to this one, grouped by the field that links
     * it: what this end of the link is called (the kind of record the field
     * is on, until someone names it), that kind of record, the field's name,
     * how many records link and the first few of them. A link nothing comes
     * through yet has a group too, so records can be linked from this end.
     *
     * Only what the person may see is listed: tickets and projects obey
     * project visibility, and archived objects and fields are left out.
     *
     * @param  ?string  $objectId  The custom object of the record linked to, when `$kind` is a custom object's record.
     * @return list<array{key: string, record_id: string, name: string, icon: ?string, source: string, field: string, count: int, records: list<array{id: string, title: string, url: string}>}>
     */
    public static function to(string $teamId, string $userId, CustomFieldRelationEnum $kind, string $id, ?string $objectId = null): array
    {
        return self::through(self::fieldsLinkingTo($teamId, $kind, $objectId), $teamId, $userId, $id, $kind, $objectId);
    }

    /**
     * The same for several records of one kind, by record id, reading the
     * linking fields once. With no such fields it costs one query.
     *
     * @param  list<string>  $ids
     * @return array<string, list<array{key: string, record_id: string, name: string, icon: ?string, source: string, field: string, count: int, records: list<array{id: string, title: string, url: string}>}>>
     */
    public static function toMany(string $teamId, string $userId, CustomFieldRelationEnum $kind, array $ids): array
    {
        $fields = self::fieldsLinkingTo($teamId, $kind, null);
        $groups = [];

        foreach ($ids as $id) {
            $groups[$id] = $fields === [] ? [] : self::through($fields, $teamId, $userId, $id, $kind);
        }

        return $groups;
    }

    /**
     * What links to one record through one field, as a group: also when
     * nothing does, so the record can be linked from this end. Null when the
     * field is on an archived custom object.
     *
     * @return ?array{key: string, record_id: string, name: string, icon: ?string, source: string, field: string, count: int, records: list<array{id: string, title: string, url: string}>}
     */
    public static function throughField(CustomField $field, string $teamId, string $userId, string $id): ?array
    {
        return self::through([$field], $teamId, $userId, $id)[0] ?? null;
    }

    /**
     * @param  list<CustomField>  $fields
     * @param  ?CustomFieldRelationEnum  $kind  The kind of record linked to, which says which end of a link to several kinds this is. Looked up from the record when not given.
     * @return list<array{key: string, record_id: string, name: string, icon: ?string, source: string, field: string, count: int, records: list<array{id: string, title: string, url: string}>}>
     */
    private static function through(array $fields, string $teamId, string $userId, string $id, ?CustomFieldRelationEnum $kind = null, ?string $objectId = null): array
    {
        $objects = FindCustomObject::listForTeam($teamId);
        $groups = [];

        foreach ($fields as $field) {
            $target = $field->getTarget()->toEnum();
            $object = $objects->first(fn (CustomObject $object): bool => $field->getObjectId()->equalsTo($object->getId()->toString()));

            if ($target === CustomFieldTargetEnum::Record && $object->isNull()) {
                continue;
            }

            $end = $kind === null ? $field->destinationOf($teamId, $id) : $field->destinationMatching($kind, $objectId);
            $far = FindCustomField::junctionTarget($field);

            if ($far->isNotNull()) {
                $group = self::throughJunction($field, $far, $end, $object, $objects, $teamId, $userId, $id);

                if ($group !== null) {
                    $groups[] = $group;
                }

                continue;
            }

            $query = self::records($target, $teamId, $userId, $object);
            CustomFieldQuery::filter($query, $field, $id);
            $count = $query->count();
            $source = $target === CustomFieldTargetEnum::Record ? $object->getNamePlural()->toString() : $target->label();

            $groups[] = [
                'key' => $field->getId()->toString(),
                'record_id' => $id,
                'name' => $end->inverseName ?? $source,
                'icon' => $end?->inverseIcon,
                'source' => $source,
                'field' => $field->getName()->toString(),
                'count' => $count,
                'records' => $count === 0 ? [] : array_values($query->limit(self::PER_GROUP)->get()->map(fn (Model $model): array => self::item($target, $model))->all()),
            ];
        }

        return $groups;
    }

    /**
     * What a record is linked to through a junction object: a vehicle's
     * drivers, where each assignment names a vehicle (`$field`) and a driver
     * (`$far`). The group lists the drivers, not the assignments in between.
     * Null when the object the far link points at is archived.
     *
     * @return ?array{key: string, record_id: string, name: string, icon: ?string, source: string, field: string, count: int, records: list<array{id: string, title: string, url: string}>}
     */
    private static function throughJunction(CustomField $field, CustomField $far, ?CustomFieldDestination $end, CustomObject $junction, CustomObjectCollection $objects, string $teamId, string $userId, string $id): ?array
    {
        $farTarget = CustomFieldTargetEnum::from($far->getRelation()->toEnum()->value);
        $farObject = $objects->first(fn (CustomObject $object): bool => $far->getRelationObjectId()->equalsTo($object->getId()->toString()));

        if ($farTarget === CustomFieldTargetEnum::Record && $farObject->isNull()) {
            return null;
        }

        $query = self::records($farTarget, $teamId, $userId, $farObject)->whereKey(self::farIds($field, $far, $teamId, $id));
        $count = $query->count();
        $source = $farTarget === CustomFieldTargetEnum::Record ? $farObject->getNamePlural()->toString() : $farTarget->label();

        return [
            'key' => $field->getId()->toString(),
            'record_id' => $id,
            'name' => $end->inverseName ?? $source,
            'icon' => $end?->inverseIcon,
            'source' => $source,
            'field' => __('via :object', ['object' => $junction->getNamePlural()->toString()]),
            'count' => $count,
            'records' => $count === 0 ? [] : array_values($query->limit(self::PER_GROUP)->get()->map(fn (Model $model): array => self::item($farTarget, $model))->all()),
        ];
    }

    /**
     * The ids of what a record is linked to through a junction object: the
     * far link's value on every junction record whose near link is the record.
     *
     * @return list<string>
     */
    public static function farIds(CustomField $field, CustomField $far, string $teamId, string $id): array
    {
        $ids = [];

        foreach (self::junctionRecords($field, $teamId, $id)->get() as $record) {
            $values = $record->getAttribute('custom_fields');
            $linked = is_array($values) ? ($values[$far->getId()->toString()] ?? null) : null;

            if (is_string($linked)) {
                $ids[$linked] = $linked;
            }
        }

        return array_values($ids);
    }

    /**
     * The junction records that link two records to each other: the
     * assignments naming both this vehicle and this driver.
     */
    public static function junctions(CustomField $field, CustomField $far, string $teamId, string $nearId, string $farId): RecordCollection
    {
        $query = self::junctionRecords($field, $teamId, $nearId);

        CustomFieldQuery::filter($query, $far, $farId);

        return Record::collect($query->get()->all(), 'fromEloquentModel');
    }

    /**
     * The junction records whose near link is the record: a vehicle's
     * assignments.
     *
     * @return Builder<RecordEloquentModel>
     */
    private static function junctionRecords(CustomField $field, string $teamId, string $id): Builder
    {
        $query = RecordEloquentModel::query()
            ->withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->where('object_id', $field->getObjectId()->toNullableString());

        CustomFieldQuery::filter($query, $field, $id);

        return $query;
    }

    /**
     * The team's live record-link fields, on any kind of record, that point
     * at this kind.
     *
     * @return list<CustomField>
     */
    private static function fieldsLinkingTo(string $teamId, CustomFieldRelationEnum $kind, ?string $objectId): array
    {
        return array_values(CustomFieldEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->where(Type::getDatabaseTableColumnName(), CustomFieldTypeEnum::Relation->value)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->orderBy(Position::getDatabaseTableColumnName())
            ->orderBy(Name::getDatabaseTableColumnName())
            ->get()
            ->map(fn (CustomFieldEloquentModel $model): CustomField => CustomField::fromEloquentModel($model))
            ->filter(fn (CustomField $field): bool => $field->destinationMatching($kind, $objectId) !== null)
            ->all());
    }

    /**
     * The team's records of a kind that the person may see, newest first.
     *
     * @return Builder<covariant Model>
     */
    private static function records(CustomFieldTargetEnum $target, string $teamId, string $userId, CustomObject $object): Builder
    {
        $query = $target->standardObject()?->visibleQuery($teamId, $userId)
            ?? RecordEloquentModel::query()->withoutGlobalScopes()->where('team_id', $teamId)->where('object_id', $object->getId()->toString());

        return $query->latest();
    }

    /**
     * @return array{id: string, title: string, url: string}
     */
    private static function item(CustomFieldTargetEnum $target, Model $model): array
    {
        $standard = $target->standardObject();

        return [
            'id' => Types::string($model->getKey()),
            'title' => $standard?->title($model) ?? Types::string($model->getAttribute('name')),
            'url' => $standard?->url($model) ?? route('records.show', [Types::string($model->getAttribute('object_id')), Types::string($model->getKey())]),
        ];
    }
}
