<?php

declare(strict_types=1);

namespace App\Lead\Properties;

use Mom\Data\AbstractInteger;

/**
 * Where the lead sits in its status's column on the board, from the top.
 */
final class Position extends AbstractInteger
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'position';
    }
}
