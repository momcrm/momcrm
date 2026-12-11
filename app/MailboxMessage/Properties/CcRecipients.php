<?php

declare(strict_types=1);

namespace App\MailboxMessage\Properties;

use Mom\Data\AbstractCollection;

/**
 * The addresses a reply was copied to, in lower case.
 */
final class CcRecipients extends AbstractCollection
{
    public static function getName(): string
    {
        return 'cc_recipients';
    }
}
