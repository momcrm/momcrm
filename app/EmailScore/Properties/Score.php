<?php

declare(strict_types=1);

namespace App\EmailScore\Properties;

use Mom\Data\AbstractInteger;

/**
 * The points the address has earned by opening the team's marketing emails
 * and following links in them.
 */
final class Score extends AbstractInteger
{
    public static function getName(): string
    {
        return 'score';
    }
}
