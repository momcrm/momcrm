<?php

declare(strict_types=1);

namespace App\TimeEntry\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * Who did the work; null once they are deleted.
 */
final class UserId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'user_id';
    }
}
