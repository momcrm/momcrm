<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The sequence it is an email of.
 */
final class SequenceId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email_sequence_id';
    }
}
