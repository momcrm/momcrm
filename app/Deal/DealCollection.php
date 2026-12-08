<?php

declare(strict_types=1);

namespace App\Deal;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, Deal>
 */
final class DealCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return Deal::class;
    }
}
