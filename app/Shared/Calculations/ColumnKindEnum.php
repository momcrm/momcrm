<?php

declare(strict_types=1);

namespace App\Shared\Calculations;

/**
 * What a list column holds, as far as working out a figure over it goes.
 */
enum ColumnKindEnum: string
{
    case Text = 'text';
    case Number = 'number';
    case Date = 'date';
    case Boolean = 'boolean';
}
