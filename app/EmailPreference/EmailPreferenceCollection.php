<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, EmailPreference>
 */
final class EmailPreferenceCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return EmailPreference::class;
    }
}
