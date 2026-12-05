<?php

declare(strict_types=1);

namespace App\Ticket\Properties;

use Mom\Data\AbstractDate;

/**
 * When the ticket must be closed under the SLA, set by TicketSla. Never taken from a form.
 */
final class ResolutionDueAt extends AbstractDate
{
    public static bool $includeInDatabaseCreate = false;

    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'resolution_due_at';
    }
}
