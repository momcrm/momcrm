<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use Mom\Data\AbstractInteger;

/**
 * The email score the condition is about, when it is about one.
 */
final class ConditionScore extends AbstractInteger
{
    public const int MAX = 100000;

    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'condition_score';
    }
}
