<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Properties;

use Mom\Data\AbstractString;

/**
 * Whether they were picked as a lead or as a contact, as a morph alias.
 */
final class RecordType extends AbstractString
{
    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'record_type';
    }
}
