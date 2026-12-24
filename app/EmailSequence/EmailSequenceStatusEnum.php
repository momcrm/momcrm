<?php

declare(strict_types=1);

namespace App\EmailSequence;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Whether a sequence is being written, is on, or is paused. While it is
 * paused nobody joins and nothing is sent; everyone stays where they are.
 */
enum EmailSequenceStatusEnum: string
{
    use Enum;
    use EnumOptions;

    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Active => 'On',
            self::Paused => 'Paused',
        };
    }
}
