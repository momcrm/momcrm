<?php

declare(strict_types=1);

namespace App\Deal\Properties;

use Mom\Data\AbstractInteger;

/**
 * Where the deal sits in its status's column on the board, from the top.
 */
final class Position extends AbstractInteger
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'position';
    }
}
