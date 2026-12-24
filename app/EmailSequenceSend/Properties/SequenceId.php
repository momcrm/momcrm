<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The sequence the email is of.
 */
final class SequenceId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email_sequence_id';
    }
}
