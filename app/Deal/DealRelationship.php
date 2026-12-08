<?php

declare(strict_types=1);

namespace App\Deal;

use App\Shared\Traits\Enum;

enum DealRelationship: string
{
    use Enum;

    case Contact = 'contact';
    case Customer = 'customer';
    case Owner = 'owner';
}
