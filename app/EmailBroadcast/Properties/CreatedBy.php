<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The team member who wrote the broadcast.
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
