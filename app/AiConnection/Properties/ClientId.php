<?php

declare(strict_types=1);

namespace App\AiConnection\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The app as Passport knows it: the id it got when it registered itself.
 */
final class ClientId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'client_id';
    }
}
