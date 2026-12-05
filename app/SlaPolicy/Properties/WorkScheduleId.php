<?php

declare(strict_types=1);

namespace App\SlaPolicy\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The team's work schedule whose hours the clock counts, skipping the team's
 * holidays; null for a clock that runs around the clock.
 */
final class WorkScheduleId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'work_schedule_id';
    }
}
