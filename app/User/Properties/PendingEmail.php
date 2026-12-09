<?php

declare(strict_types=1);

namespace App\User\Properties;

use Mom\Data\AbstractString;

/**
 * The address someone asked to change their email to, until they prove it is
 * theirs with the code sent to it.
 */
final class PendingEmail extends AbstractString
{
    public static function getName(): string
    {
        return 'pending_email';
    }
}
