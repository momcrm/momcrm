<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The broadcast they are a recipient of.
 */
final class BroadcastId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email_broadcast_id';
    }
}
