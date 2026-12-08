<?php

declare(strict_types=1);

namespace App\Lead;

use App\Shared\Traits\Enum;

/**
 * Where a converted lead's company or contact comes from: one made from the
 * lead, one the team has already, or none at all.
 */
enum LeadConversionChoiceEnum: string
{
    use Enum;

    case New = 'new';
    case Existing = 'existing';
    case None = 'none';
}
