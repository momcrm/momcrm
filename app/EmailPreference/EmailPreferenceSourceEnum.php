<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\Shared\Traits\Enum;

/**
 * Who last set an email preference: the person themselves, from their
 * preferences page, or someone in the team on their behalf.
 */
enum EmailPreferenceSourceEnum: string
{
    use Enum;

    case Person = 'person';
    case Staff = 'staff';
}
