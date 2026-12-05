<?php

declare(strict_types=1);

namespace App\TimeEntry;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, TimeEntry>
 */
final class TimeEntryCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return TimeEntry::class;
    }
}
