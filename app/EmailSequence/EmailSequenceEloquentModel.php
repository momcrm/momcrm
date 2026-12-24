<?php

declare(strict_types=1);

namespace App\EmailSequence;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\EmailSequence\Factories\EmailSequenceFactory;
use App\EmailSequence\Properties\Id;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A series of marketing emails each person in a segment gets in turn.
 *
 * @property CarbonImmutable|null $checked_at
 * @property CarbonImmutable|null $created_at
 * @property string|null $created_by
 * @property string $id
 * @property string $name
 * @property string|null $reply_to
 * @property string|null $segment_id
 * @property CarbonImmutable|null $started_at
 * @property string $status
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class EmailSequenceEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<EmailSequenceFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::EmailSequences->value;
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
            'started_at' => 'immutable_datetime',
            'checked_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): EmailSequenceFactory
    {
        return EmailSequenceFactory::new();
    }
}
