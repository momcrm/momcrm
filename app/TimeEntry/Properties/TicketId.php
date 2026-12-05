<?php

declare(strict_types=1);

namespace App\TimeEntry\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The ticket the time was spent on.
 */
final class TicketId extends AbstractUuid
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'ticket_id';
    }
}
