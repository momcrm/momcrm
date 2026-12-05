<?php

declare(strict_types=1);

namespace App\TimeEntry\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The charge that bills the time, for billable time on a ticket with a
 * company. Null for time that isn't billed, or once the charge is deleted.
 */
final class ChargeId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'charge_id';
    }
}
