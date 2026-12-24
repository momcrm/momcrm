<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\Shared\Traits\Enum;

/**
 * Who last set an email preference: the person themselves, from their
 * preferences page, someone in the team on their behalf, or the mail
 * service, which reported that the address does not exist or that the person
 * marked an email as spam.
 */
enum EmailPreferenceSourceEnum: string
{
    use Enum;

    case Person = 'person';
    case Staff = 'staff';
    case Bounce = 'bounce';
    case Complaint = 'complaint';
}
