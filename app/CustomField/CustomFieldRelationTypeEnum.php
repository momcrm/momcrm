<?php

declare(strict_types=1);

namespace App\CustomField;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Which end of a record link an object is given when the link is added to
 * it. Either way the link has both ends: one object's records each point at
 * one record of the other, which lists the records pointing at it.
 */
enum CustomFieldRelationTypeEnum: string
{
    use Enum;
    use EnumOptions;

    /** Each record of the object points at one record of the other. */
    case BelongsTo = 'belongs_to';

    /** Each record of the object lists the other's records that point at it. */
    case HasMany = 'has_many';

    public function label(): string
    {
        return match ($this) {
            self::BelongsTo => 'Belongs to',
            self::HasMany => 'Has many',
        };
    }
}
