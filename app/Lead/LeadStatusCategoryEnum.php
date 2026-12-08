<?php

declare(strict_types=1);

namespace App\Lead;

use App\Choice\ChoiceListEnum;
use App\Shared\Table;
use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What a team's lead status means to the app, whatever the team calls it:
 * open leads are still being worked, won ones are qualified, and lost ones
 * were given up, with a reason.
 */
enum LeadStatusCategoryEnum: string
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
            self::Won => 'Qualified',
            self::Lost => 'Lost',
        };
    }

    /**
     * The ids of every lead status in this category, as a subquery for
     * `whereIn('status_id', ...)`.
     */
    public function statusIds(): Builder
    {
        return DB::table(Table::Choices->value)
            ->select('id')
            ->where('list', ChoiceListEnum::LeadStatus->value)
            ->where('category', $this->value);
    }
}
