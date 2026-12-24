<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * What the person behind an email address said about a team's marketing
 * emails. An address nobody has said anything about has neither.
 */
enum EmailPreferenceStatusEnum: string
{
    use Enum;
    use EnumOptions;

    case Subscribed = 'subscribed';
    case Unsubscribed = 'unsubscribed';

    public function label(): string
    {
        return match ($this) {
            self::Subscribed => 'Subscribed',
            self::Unsubscribed => 'Unsubscribed',
        };
    }
}
