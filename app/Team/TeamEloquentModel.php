<?php

declare(strict_types=1);

namespace App\Team;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\Shared\Table;
use App\Team\Factories\TeamFactory;
use App\Team\Properties\Id;
use App\Team\Properties\IsPersonal;
use App\Team\Properties\OwnerId;
use App\Team\Properties\SidebarLayout;
use App\Team\Properties\SuspendedAt;
use App\TeamUser\Properties\Role;
use App\TeamUser\Properties\TeamId;
use App\TeamUser\Properties\UserId;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property string $id
 * @property string $owner_id
 * @property string $name
 * @property string|null $logo_path
 * @property string $timesheet_period
 * @property string|null $timesheet_starts_on
 * @property string|null $billing_name
 * @property string|null $tax_id_label
 * @property string|null $tax_id
 * @property string|null $billing_email
 * @property string|null $billing_phone
 * @property string|null $billing_address
 * @property string|null $payment_details
 * @property int $days_to_pay
 * @property string|null $bpay_biller_code
 * @property bool $allows_ai_apps
 * @property bool $personal_team
 * @property int|null $secret_confirmation_minutes
 * @property array<string, mixed>|null $sidebar_layout
 * @property CarbonImmutable|null $suspended_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
final class TeamEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->id;
    }

    public function getTable(): string
    {
        return Table::Teams->value;
    }

    public function getKeyName(): string
    {
        return Id::getDatabaseTableColumnName();
    }

    /**
     * Related tables reference this model as TeamId's column, not the class-derived default.
     */
    public function getForeignKey(): string
    {
        return TeamId::getDatabaseTableColumnName();
    }

    /**
     * @return BelongsTo<UserEloquentModel, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(
            related: UserEloquentModel::class,
            foreignKey: OwnerId::getDatabaseTableColumnName(),
            relation: TeamRelationship::Owner->value,
        );
    }

    /**
     * @return BelongsToMany<UserEloquentModel, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            related: UserEloquentModel::class,
            table: Table::TeamUser->value,
            foreignPivotKey: TeamId::getDatabaseTableColumnName(),
            relatedPivotKey: UserId::getDatabaseTableColumnName(),
            relation: TeamRelationship::Users->value,
        )->withPivot(Role::getDatabaseTableColumnName())->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            IsPersonal::getDatabaseTableColumnName() => 'boolean',
            SidebarLayout::getDatabaseTableColumnName() => 'array',
            SuspendedAt::getDatabaseTableColumnName() => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): TeamFactory
    {
        return TeamFactory::new();
    }
}
