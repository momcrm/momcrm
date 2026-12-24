<?php

declare(strict_types=1);

namespace App\Segment;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\Segment\Factories\SegmentFactory;
use App\Segment\Properties\Id;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A team's saved audience: the filters of its leads list or of its contacts
 * list, under a name.
 *
 * @property CarbonImmutable|null $created_at
 * @property string|null $created_by
 * @property array<string, mixed>|null $filters
 * @property string $id
 * @property string $name
 * @property string $target
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class SegmentEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<SegmentFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::Segments->value;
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
            'filters' => 'array',
        ];
    }

    protected static function newFactory(): SegmentFactory
    {
        return SegmentFactory::new();
    }
}
