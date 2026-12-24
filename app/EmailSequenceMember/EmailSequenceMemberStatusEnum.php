<?php

declare(strict_types=1);

namespace App\EmailSequenceMember;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Whether someone is still going through a sequence, has had its last
 * email, or was stopped before the end.
 */
enum EmailSequenceMemberStatusEnum: string
{
    use Enum;
    use EnumOptions;

    case Active = 'active';
    case Finished = 'finished';
    case Stopped = 'stopped';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Going',
            self::Finished => 'Finished',
            self::Stopped => 'Stopped',
        };
    }
}
