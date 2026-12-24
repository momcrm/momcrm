<?php

declare(strict_types=1);

namespace App\Segment\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The team member who saved the segment.
 */
final class CreatedBy extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'created_by';
    }
}
