<?php

declare(strict_types=1);

namespace App\CustomObject;

use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\Actions\FindCustomObject;
use App\CustomObject\Exceptions\CouldNotFindCustomObject;

/**
 * The object a settings page is about, named in its address by a built-in
 * kind ("ticket") or a custom object's id, with what the pages under
 * Settings → Objects all need to know about it and about the objects around
 * it.
 */
final readonly class ObjectPage
{
    private function __construct(
        private CustomObjectCollection $objects,
        private ?StandardObjectEnum $standard,
        private CustomObject $custom,
    ) {}

    /**
     * @throws CouldNotFindCustomObject when it is neither a built-in kind nor one of the team's live objects
     */
    public static function find(string $teamId, string $object): self
    {
        $objects = FindCustomObject::listForTeam($teamId);
        $standard = StandardObjectEnum::tryFrom($object);
        $custom = $objects->first(fn (CustomObject $custom): bool => $custom->getId()->equalsTo($object));

        if ($standard === null && $custom->isNull()) {
            throw CouldNotFindCustomObject::notFound();
        }

        return new self($objects, $standard, $custom);
    }

    /**
     * A built-in kind or the custom object's id.
     */
    public function key(): string
    {
        return $this->standard === null ? $this->custom->getId()->toString() : $this->standard->value;
    }

    /**
     * What its custom fields are filed under.
     */
    public function target(): CustomFieldTargetEnum
    {
        return $this->standard === null ? CustomFieldTargetEnum::Record : CustomFieldTargetEnum::from($this->standard->value);
    }

    /**
     * The custom object's id; null for a built-in kind.
     */
    public function objectId(): ?string
    {
        return $this->standard === null ? $this->custom->getId()->toString() : null;
    }

    public function standard(): ?StandardObjectEnum
    {
        return $this->standard;
    }

    /**
     * The team's live custom objects.
     */
    public function objects(): CustomObjectCollection
    {
        return $this->objects;
    }

    /**
     * What a page says about the object at its top.
     *
     * @return array{key: string, name: string, label: string, description: ?string, icon: ?string, hue: ?int, is_standard: bool, records_url: ?string}
     */
    public function header(): array
    {
        if ($this->standard === null) {
            return [
                'key' => $this->key(),
                'name' => $this->custom->getName()->toString(),
                'label' => $this->custom->getNamePlural()->toString(),
                'description' => $this->custom->getDescription()->toNullableString(),
                'icon' => $this->custom->getIcon()->toNullableString(),
                'hue' => $this->custom->getHue()->toNullableInteger(),
                'is_standard' => false,
                'records_url' => route('records.index', $this->key()),
            ];
        }

        return [
            'key' => $this->key(),
            'name' => ucfirst($this->standard->labelSingular()),
            'label' => $this->standard->label(),
            'description' => null,
            'icon' => $this->standard->icon(),
            'hue' => null,
            'is_standard' => true,
            'records_url' => $this->standard->recordsUrl(),
        ];
    }

    /**
     * Every object a link can lead to or come from: the built-in kinds, then
     * the team's own.
     *
     * @return list<array{key: string, label: string, icon: ?string, hue: ?int}>
     */
    public function catalog(): array
    {
        $catalog = [];

        foreach (StandardObjectEnum::cases() as $other) {
            $catalog[] = ['key' => $other->value, 'label' => $other->label(), 'icon' => $other->icon(), 'hue' => null];
        }

        foreach ($this->objects as $other) {
            $catalog[] = [
                'key' => $other->getId()->toString(),
                'label' => $other->getNamePlural()->toString(),
                'icon' => $other->getIcon()->toNullableString(),
                'hue' => $other->getHue()->toNullableInteger(),
            ];
        }

        return $catalog;
    }

    /**
     * The same objects with what a preview of a link needs: what one record
     * is called, where the object comes from, and the name of one of its
     * records the signed-in person may see, if it has any.
     *
     * @return list<array{key: string, label: string, name: string, icon: ?string, hue: ?int, is_standard: bool, sample: ?string}>
     */
    public function catalogWithSamples(string $teamId): array
    {
        $catalog = [];

        foreach (StandardObjectEnum::cases() as $other) {
            $catalog[] = [
                'key' => $other->value,
                'label' => $other->label(),
                'name' => ucfirst($other->labelSingular()),
                'icon' => $other->icon(),
                'hue' => null,
                'is_standard' => true,
                'sample' => self::sample(CustomFieldRelationEnum::from($other->value), $teamId),
            ];
        }

        foreach ($this->objects as $other) {
            $catalog[] = [
                'key' => $other->getId()->toString(),
                'label' => $other->getNamePlural()->toString(),
                'name' => $other->getName()->toString(),
                'icon' => $other->getIcon()->toNullableString(),
                'hue' => $other->getHue()->toNullableInteger(),
                'is_standard' => false,
                'sample' => self::sample(CustomFieldRelationEnum::Record, $teamId, $other->getId()->toString()),
            ];
        }

        return $catalog;
    }

    /**
     * The name of the first record a picker would offer, if there is one.
     */
    public static function sample(CustomFieldRelationEnum $kind, string $teamId, ?string $objectId = null): ?string
    {
        return $kind->search($teamId, '', 1, $objectId)[0]['label'] ?? null;
    }
}
