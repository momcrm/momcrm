<?php

declare(strict_types=1);

namespace App\Segment;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, Segment>
 */
final class SegmentCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return Segment::class;
    }
}
