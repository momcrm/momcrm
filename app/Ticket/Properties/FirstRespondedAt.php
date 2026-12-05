<?php

declare(strict_types=1);

namespace App\Ticket\Properties;

use Mom\Data\AbstractDate;

/**
 * When a member first replied to the client, for the SLA. Never taken from a form.
 */
final class FirstRespondedAt extends AbstractDate
{
    public static bool $includeInDatabaseCreate = false;

    public static bool $includeInDatabaseUpdate = false;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'first_responded_at';
    }
}
