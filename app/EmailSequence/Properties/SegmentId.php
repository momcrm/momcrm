<?php

declare(strict_types=1);

namespace App\EmailSequence\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The segment whose people go through it.
 */
final class SegmentId extends AbstractUuid
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'segment_id';
    }
}
