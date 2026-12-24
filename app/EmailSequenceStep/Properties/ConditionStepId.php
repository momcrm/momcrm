<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The earlier step of the sequence the condition is about, when it is
 * about an email being opened or a link in it followed.
 */
final class ConditionStepId extends AbstractUuid
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'condition_step_id';
    }
}
