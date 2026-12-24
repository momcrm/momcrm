<?php

declare(strict_types=1);

namespace App\EmailSequenceStep;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailSequenceStep>
 */
final class EmailSequenceStepCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailSequenceStep::class;
    }
}
