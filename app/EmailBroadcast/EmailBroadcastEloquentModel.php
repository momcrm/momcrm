<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\EmailBroadcast\Factories\EmailBroadcastFactory;
use App\EmailBroadcast\Properties\Id;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A marketing email a team sends once to a segment.
 *
 * @property string|null $body
 * @property CarbonImmutable|null $created_at
 * @property string|null $created_by
 * @property CarbonImmutable|null $finished_at
 * @property string $id
 * @property string|null $reply_to
 * @property CarbonImmutable|null $scheduled_at
 * @property string|null $segment_id
 * @property string|null $segment_name
 * @property CarbonImmutable|null $started_at
 * @property string $status
 * @property string|null $subject
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class EmailBroadcastEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<EmailBroadcastFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::EmailBroadcasts->value;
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
            'scheduled_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): EmailBroadcastFactory
    {
        return EmailBroadcastFactory::new();
    }
}
