<?php

declare(strict_types=1);

namespace App\EmailSequence;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailSequence>
 */
final class EmailSequenceCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailSequence::class;
    }
}
