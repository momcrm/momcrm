<?php

declare(strict_types=1);

namespace App\CustomField\Actions;

use App\CustomField\CustomFieldDestination;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\Properties\InverseIcon;
use App\CustomField\Properties\InverseName;
use App\CustomField\Properties\MoreDestinations;
use App\CustomField\Properties\Relation;
use App\CustomField\Properties\RelationObjectId;

/**
 * Takes a custom object out of the team's links that can point at it among
 * other kinds of record, before the object is deleted. A link whose first
 * destination it was moves on to its next, so the link survives. Links
 * that point at nothing else are left alone: they go with the object.
 */
final readonly class RemoveCustomFieldDestination
{
    public function __construct(
        private string $teamId,
        private string $objectId,
    ) {}

    public function __invoke(): void
    {
        foreach (FindCustomField::allForTeam($this->teamId) as $field) {
            $more = $field->getMoreDestinations()->toDestinations();
            $kept = array_values(array_filter($more, fn (CustomFieldDestination $destination): bool => $destination->objectId !== $this->objectId));
            $isFirst = $field->getRelationObjectId()->equalsTo($this->objectId);

            if ($more === [] || (! $isFirst && count($kept) === count($more))) {
                continue;
            }

            $first = $isFirst ? array_shift($kept) : null;

            CustomFieldEloquentModel::query()->withoutGlobalScopes()->findOrFail($field->getId()->toString())->update([
                ...($first === null ? [] : [
                    Relation::getDatabaseTableColumnName() => $first->relation->value,
                    RelationObjectId::getDatabaseTableColumnName() => $first->objectId,
                    InverseName::getDatabaseTableColumnName() => $first->inverseName,
                    InverseIcon::getDatabaseTableColumnName() => $first->inverseIcon,
                ]),
                MoreDestinations::getDatabaseTableColumnName() => $kept === []
                    ? null
                    : array_map(fn (CustomFieldDestination $destination): array => $destination->toStored(), $kept),
            ]);
        }

        FindCustomField::forget($this->teamId);
    }

    public static function forObject(string $teamId, string $objectId): void
    {
        new self($teamId, $objectId)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
