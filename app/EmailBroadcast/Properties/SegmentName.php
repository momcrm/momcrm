<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Properties;

use Mom\Data\AbstractString;

/**
 * What the segment was called when sending began, so a sent broadcast
 * still says who it went to after the segment is renamed or deleted.
 */
final class SegmentName extends AbstractString
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'segment_name';
    }
}
