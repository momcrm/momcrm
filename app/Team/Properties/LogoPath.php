<?php

declare(strict_types=1);

namespace App\Team\Properties;

use Mom\Data\AbstractString;

/**
 * Where the team's logo is kept on the files disk; null for a team without
 * one, whose emails show the first letter of its name instead.
 */
final class LogoPath extends AbstractString
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'logo_path';
    }
}
