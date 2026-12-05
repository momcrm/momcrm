<?php

declare(strict_types=1);

namespace App\SlaPolicy;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\Shared\Table;
use App\SlaPolicy\Factories\SlaPolicyFactory;
use App\SlaPolicy\Properties\Id;
use App\SlaPolicy\Properties\IsDefault;
use App\SlaPolicy\Properties\Targets;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable|null $created_at
 * @property string $id
 * @property bool $is_default
 * @property string $name
 * @property array<string, mixed> $targets
 * @property string $team_id
 * @property string $timezone
 * @property CarbonImmutable|null $updated_at
 * @property string|null $work_schedule_id
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class SlaPolicyEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<SlaPolicyFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::SlaPolicies->value;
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
            IsDefault::getDatabaseTableColumnName() => 'boolean',
            Targets::getDatabaseTableColumnName() => 'array',
        ];
    }

    protected static function newFactory(): SlaPolicyFactory
    {
        return SlaPolicyFactory::new();
    }
}
