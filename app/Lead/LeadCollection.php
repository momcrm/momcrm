<?php

declare(strict_types=1);

namespace App\Lead;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, Lead>
 */
final class LeadCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return Lead::class;
    }
}
