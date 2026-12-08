<?php

declare(strict_types=1);

namespace App\Deal;

use App\Choice\Choice;
use App\Choice\ChoiceListEnum;
use App\Shared\Table;
use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What a team's deal status means to the app, whatever the team calls it:
 * open deals are still being worked, won ones were closed, and lost ones
 * were given up, with a reason.
 */
enum DealStatusCategoryEnum: string
{
    use Enum;
    use EnumOptions;

    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Won => 'Won',
            self::Lost => 'Lost',
        };
    }

    /**
     * Whether a deal in this status is over: won or lost.
     */
    public static function isClosed(Choice $status): bool
    {
        return $status->hasCategory(self::Won) || $status->hasCategory(self::Lost);
    }

    /**
     * The ids of every deal status in this category, as a subquery for
     * `whereIn('status_id', ...)`.
     */
    public function statusIds(): Builder
    {
        return DB::table(Table::Choices->value)
            ->select('id')
            ->where('list', ChoiceListEnum::DealStatus->value)
            ->where('category', $this->value);
    }
}
