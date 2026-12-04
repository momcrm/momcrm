<?php

declare(strict_types=1);

namespace App\CustomField\Properties;

use App\CustomField\CustomFieldDestination;
use App\CustomField\CustomFieldRelationEnum;
use Illuminate\Database\Eloquent\Model;
use Mom\Data\AbstractCollection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * The kinds of record a link can point at besides its first, which is in
 * Relation: a list of {relation, relation_object_id, inverse_name,
 * inverse_icon}. Null for a link to one kind, and for any other field.
 */
final class MoreDestinations extends AbstractCollection
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'more_destinations';
    }

    /**
     * Stored as null rather than an empty list.
     *
     * @param  AbstractData<Model>  $data
     * @return ?list<array{relation: string, relation_object_id: ?string, inverse_name: ?string, inverse_icon: ?string}>
     */
    public static function forDatabaseCreateValue(AbstractValue $value, AbstractData $data): ?array
    {
        $destinations = $value instanceof self
            ? array_map(fn (CustomFieldDestination $destination): array => $destination->toStored(), $value->toDestinations())
            : [];

        return $destinations === [] ? null : $destinations;
    }

    /**
     * @param  AbstractData<Model>  $data
     * @return ?list<array{relation: string, relation_object_id: ?string, inverse_name: ?string, inverse_icon: ?string}>
     */
    public static function forDatabaseUpdateValue(AbstractValue $value, AbstractData $data): ?array
    {
        return self::forDatabaseCreateValue($value, $data);
    }

    /**
     * @return list<CustomFieldDestination>
     */
    public function toDestinations(): array
    {
        $destinations = [];

        foreach ($this->toCollection() as $entry) {
            $relation = is_array($entry) && is_string($entry['relation'] ?? null) ? CustomFieldRelationEnum::tryFrom($entry['relation']) : null;

            if (is_array($entry) && $relation !== null) {
                $objectId = $entry['relation_object_id'] ?? null;
                $name = $entry['inverse_name'] ?? null;
                $icon = $entry['inverse_icon'] ?? null;

                $destinations[] = new CustomFieldDestination(
                    $relation,
                    is_string($objectId) ? $objectId : null,
                    is_string($name) ? $name : null,
                    is_string($icon) ? $icon : null,
                );
            }
        }

        return $destinations;
    }
}
