<?php

declare(strict_types=1);

namespace App\EmailSequenceStep;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\EmailSequenceStep\Factories\EmailSequenceStepFactory;
use App\EmailSequenceStep\Properties\Id;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One email of a sequence.
 *
 * @property string $body
 * @property string|null $condition
 * @property int|null $condition_score
 * @property string|null $condition_step_id
 * @property CarbonImmutable|null $created_at
 * @property int $delay_minutes
 * @property string $email_sequence_id
 * @property string $id
 * @property int $position
 * @property string $subject
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class EmailSequenceStepEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<EmailSequenceStepFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::EmailSequenceSteps->value;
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
            'delay_minutes' => 'integer',
            'condition_score' => 'integer',
        ];
    }

    protected static function newFactory(): EmailSequenceStepFactory
    {
        return EmailSequenceStepFactory::new();
    }
}
