<?php

declare(strict_types=1);

namespace App\LeadForm\Properties;

use App\LeadForm\LeadFormFieldEnum;
use Mom\Data\AbstractCollection;

/**
 * The fields the form asks for, each by its name with whether it must be
 * filled in. A field left out is not asked for.
 */
final class Fields extends AbstractCollection
{
    public static function getName(): string
    {
        return 'fields';
    }

    /**
     * The fields asked for, in the order the form shows them, with whether
     * each must be filled in. The defaults until the team changes them.
     *
     * @return array<string, bool>
     */
    public function toShown(): array
    {
        $saved = $this->toNullableArray();

        if ($saved === null) {
            return LeadFormFieldEnum::defaults();
        }

        $shown = [];

        foreach (LeadFormFieldEnum::cases() as $field) {
            if (array_key_exists($field->value, $saved)) {
                $shown[$field->value] = $saved[$field->value] === true;
            }
        }

        return $shown;
    }
}
