<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The lead or contact they were picked as.
 */
final class RecordId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'record_id';
    }
}
