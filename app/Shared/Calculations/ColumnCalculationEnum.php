<?php

declare(strict_types=1);

namespace App\Shared\Calculations;

use App\Shared\Traits\Enum;

/**
 * A figure a list's footer can show for one of its columns, worked out over
 * every record the list's search and filters match, not only one page.
 */
enum ColumnCalculationEnum: string
{
    use Enum;

    case CountAll = 'count_all';
    case CountEmpty = 'count_empty';
    case CountNotEmpty = 'count_not_empty';
    case CountUnique = 'count_unique';
    case CountTrue = 'count_true';
    case CountFalse = 'count_false';
    case PercentEmpty = 'percent_empty';
    case PercentNotEmpty = 'percent_not_empty';
    case Sum = 'sum';
    case Average = 'average';
    case Min = 'min';
    case Max = 'max';
    case Earliest = 'earliest';
    case Latest = 'latest';

    /**
     * Whether the figure means anything for a column of this kind: sums and
     * averages need numbers, earliest and latest need dates, true and false
     * need a yes-or-no column.
     */
    public function appliesTo(ColumnKindEnum $kind): bool
    {
        return match ($this) {
            self::Sum, self::Average, self::Min, self::Max => $kind === ColumnKindEnum::Number,
            self::Earliest, self::Latest => $kind === ColumnKindEnum::Date,
            self::CountTrue, self::CountFalse => $kind === ColumnKindEnum::Boolean,
            default => true,
        };
    }
}
