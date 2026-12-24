<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use Mom\Data\AbstractInteger;

/**
 * Where it comes in its sequence, counted from nought.
 */
final class Position extends AbstractInteger
{
    public static function getName(): string
    {
        return 'position';
    }
}
