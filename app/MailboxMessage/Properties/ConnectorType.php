<?php

declare(strict_types=1);

namespace App\MailboxMessage\Properties;

use Mom\Data\AbstractString;

/**
 * The key of the connector type the message went through, such as "google".
 * It stays when the mailbox is disconnected.
 */
final class ConnectorType extends AbstractString
{
    public static function getName(): string
    {
        return 'connector_type';
    }
}
