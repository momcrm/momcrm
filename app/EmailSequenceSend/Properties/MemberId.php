<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * Who it was sent to.
 */
final class MemberId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'email_sequence_member_id';
    }
}
