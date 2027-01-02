<?php

declare(strict_types=1);

namespace App\AiConnection\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * Whose access the app works with.
 */
final class UserId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'user_id';
    }
}
