<?php

declare(strict_types=1);

namespace App\Lead;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Roughly how many people work at the lead's organisation.
 */
enum LeadEmployeesEnum: string
{
    use Enum;
    use EnumOptions;

    case OneToTen = '1-10';
    case ElevenToFifty = '11-50';
    case FiftyOneToTwoHundred = '51-200';
    case TwoHundredOneToFiveHundred = '201-500';
    case FiveHundredOneToThousand = '501-1000';
    case OverThousand = '1000+';

    public function label(): string
    {
        return match ($this) {
            self::OneToTen => '1–10',
            self::ElevenToFifty => '11–50',
            self::FiftyOneToTwoHundred => '51–200',
            self::TwoHundredOneToFiveHundred => '201–500',
            self::FiveHundredOneToThousand => '501–1,000',
            self::OverThousand => 'Over 1,000',
        };
    }
}
