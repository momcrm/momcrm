<?php

declare(strict_types=1);

namespace App\Note\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * Who wrote the note.
 */
final class UserId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'user_id';
    }
}
