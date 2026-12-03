<?php

declare(strict_types=1);

namespace App\UpdateConnection\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * Who gave MomCRM the token.
 */
final class ConnectedById extends AbstractUuid
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'connected_by_id';
    }
}
