<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The lead the deal was converted from, if it was.
 */
final class LeadId extends AbstractUuid
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'lead_id';
    }
}
