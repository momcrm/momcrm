<?php

declare(strict_types=1);

namespace App\LeadForm\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * Who the form's leads are given to, and who is told of each; nobody when
 * empty, and then the team's owners and admins are told.
 */
final class OwnerId extends AbstractUuid
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'owner_id';
    }
}
