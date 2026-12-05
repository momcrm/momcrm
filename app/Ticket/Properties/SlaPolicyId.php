<?php

declare(strict_types=1);

namespace App\Ticket\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The SLA policy the ticket was timed against, set by TicketSla. Never taken from a form.
 */
final class SlaPolicyId extends AbstractUuid
{
    public static bool $includeInDatabaseCreate = false;

    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'sla_policy_id';
    }
}
