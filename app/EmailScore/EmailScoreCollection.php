<?php

declare(strict_types=1);

namespace App\EmailScore;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailScore>
 */
final class EmailScoreCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailScore::class;
    }
}
