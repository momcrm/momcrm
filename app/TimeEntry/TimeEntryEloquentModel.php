<?php

declare(strict_types=1);

namespace App\TimeEntry;

use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use App\TimeEntry\Factories\TimeEntryFactory;
use App\TimeEntry\Properties\Billable;
use App\TimeEntry\Properties\Id;
use App\TimeEntry\Properties\Minutes;
use App\TimeEntry\Properties\WorkedOn;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $billable
 * @property string|null $charge_id
 * @property CarbonImmutable|null $created_at
 * @property string $id
 * @property int $minutes
 * @property string|null $note
 * @property string $team_id
 * @property string $ticket_id
 * @property CarbonImmutable|null $updated_at
 * @property string|null $user_id
 * @property CarbonImmutable $worked_on
 */
#[ScopedBy(CurrentTeamScope::class)]
final class TimeEntryEloquentModel extends Model
{
    /** @use HasFactory<TimeEntryFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Table::TimeEntries->value;
    }

    public function getKeyName(): string
    {
        return Id::getDatabaseTableColumnName();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Billable::getDatabaseTableColumnName() => 'boolean',
            Minutes::getDatabaseTableColumnName() => 'integer',
            WorkedOn::getDatabaseTableColumnName() => 'immutable_date',
        ];
    }

    protected static function newFactory(): TimeEntryFactory
    {
        return TimeEntryFactory::new();
    }
}
