<?php

declare(strict_types=1);

namespace App\Lead;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\CustomField\Properties\CustomFieldValues;
use App\Lead\Factories\LeadFactory;
use App\Lead\Properties\Id;
use App\Lead\Properties\OwnerId;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int|null $annual_revenue_in_cents
 * @property CarbonImmutable|null $created_at
 * @property array<string, mixed>|null $custom_fields
 * @property string|null $email
 * @property string|null $employees
 * @property string|null $first_name
 * @property string $id
 * @property string|null $industry
 * @property string|null $job_title
 * @property string|null $last_name
 * @property string|null $lost_notes
 * @property string|null $lost_reason_id
 * @property string|null $mobile_phone
 * @property string|null $organization
 * @property string|null $owner_id
 * @property string|null $phone
 * @property int $position
 * @property string|null $source_id
 * @property string|null $status_id
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 * @property string|null $website
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class LeadEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::Leads->value;
    }

    public function getKeyName(): string
    {
        return Id::getDatabaseTableColumnName();
    }

    /**
     * @return BelongsTo<UserEloquentModel, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(
            related: UserEloquentModel::class,
            foreignKey: OwnerId::getDatabaseTableColumnName(),
            relation: LeadRelationship::Owner->value,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            CustomFieldValues::getDatabaseTableColumnName() => 'array',
            'annual_revenue_in_cents' => 'integer',
            'position' => 'integer',
        ];
    }

    protected static function newFactory(): LeadFactory
    {
        return LeadFactory::new();
    }
}
