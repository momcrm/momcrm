<?php

declare(strict_types=1);

namespace App\AiConnection\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The one team the app works in, whichever team the person has open.
 */
final class TeamId extends AbstractUuid
{
    public static function getName(): string
    {
        return 'team_id';
    }
}
