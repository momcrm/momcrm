<?php

declare(strict_types=1);

namespace App\Lead;

use App\Shared\Traits\Enum;

enum LeadRelationship: string
{
    use Enum;

    case Owner = 'owner';
}
