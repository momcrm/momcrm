<?php

declare(strict_types=1);

namespace App\EmailSequenceMember;

use App\EmailSequenceMember\Factories\EmailSequenceMemberFactory;
use App\EmailSequenceMember\Properties\Id;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Someone going through a sequence. It is not scoped to the current team:
 * the queue sends to them, and it acts for no team member. Nor is it
 * audited: a sequence makes one row a person, and they change as its
 * emails go out.
 *
 * @property string|null $company
 * @property CarbonImmutable|null $created_at
 * @property string $email
 * @property string $email_sequence_id
 * @property CarbonImmutable|null $finished_at
 * @property string|null $first_name
 * @property string $id
 * @property string|null $last_name
 * @property CarbonImmutable|null $next_send_at
 * @property int $position
 * @property string|null $record_id
 * @property string|null $record_type
 * @property CarbonImmutable|null $seen_at
 * @property string $status
 * @property string|null $stop_reason
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
final class EmailSequenceMemberEloquentModel extends Model
{
    /** @use HasFactory<EmailSequenceMemberFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Table::EmailSequenceMembers->value;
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
            'position' => 'integer',
            'next_send_at' => 'immutable_datetime',
            'seen_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): EmailSequenceMemberFactory
    {
        return EmailSequenceMemberFactory::new();
    }
}
