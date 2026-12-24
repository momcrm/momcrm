<?php

declare(strict_types=1);

namespace App\EmailSequence\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The team member who started the sequence.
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
