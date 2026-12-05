<?php

declare(strict_types=1);

namespace App\SlaPolicy;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, SlaPolicy>
 */
final class SlaPolicyCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return SlaPolicy::class;
    }
}
