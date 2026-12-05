<?php

declare(strict_types=1);

namespace App\Ticket\Properties;

use Mom\Data\AbstractDate;

/**
 * When a first public reply is due under the SLA, set by TicketSla. Never taken from a form.
 */
final class ResponseDueAt extends AbstractDate
{
    public static bool $includeInDatabaseCreate = false;

    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'response_due_at';
    }
}
