<?php

declare(strict_types=1);

namespace App\Segment;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * The lists a segment can be saved from.
 */
enum SegmentTargetEnum: string
{
    use Enum;
    use EnumOptions;

    case Lead = 'lead';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Lead => 'Leads',
            self::Contact => 'Contacts',
        };
    }

    /**
     * The name of the route of the list the segment is saved from.
     */
    public function listRoute(): string
    {
        return match ($this) {
            self::Lead => 'leads.index',
            self::Contact => 'contacts.index',
        };
    }
}
