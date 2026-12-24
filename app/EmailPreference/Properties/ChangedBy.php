<?php

declare(strict_types=1);

namespace App\EmailPreference\Properties;

use App\Shared\Abstracts\AbstractUuid;

/**
 * The team member who last set the status; empty when the person did.
 */
final class ChangedBy extends AbstractUuid
{
    public static bool $includeInEloquentFactory = false;

    public static function getName(): string
    {
        return 'changed_by';
    }
}
