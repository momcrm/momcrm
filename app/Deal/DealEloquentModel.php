<?php

declare(strict_types=1);

namespace App\Deal;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\Properties\CustomFieldValues;
use App\Deal\Factories\DealFactory;
use App\Deal\Properties\AmountInCents;
use App\Deal\Properties\ContactId;
use App\Deal\Properties\CustomerId;
use App\Deal\Properties\Id;
use App\Deal\Properties\OwnerId;
use App\Deal\Properties\Position;
use App\Deal\Properties\Probability;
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
 * @property int|null $amount_in_cents
 * @property string|null $closed_on
 * @property string|null $contact_id
 * @property CarbonImmutable|null $created_at
 * @property string $currency
 * @property array<string, mixed>|null $custom_fields
 * @property string|null $customer_id
 * @property string|null $expected_close_on
 * @property string $id
 * @property string|null $lead_id
 * @property string|null $lost_notes
 * @property string|null $lost_reason_id
 * @property string $name
 * @property string|null $owner_id
 * @property int $position
 * @property int|null $probability
 * @property string|null $source_id
 * @property string|null $status_id
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class DealEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<DealFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::Deals->value;
    }

    public function getKeyName(): string
    {
        return Id::getDatabaseTableColumnName();
    }

    /**
     * @return BelongsTo<CustomerEloquentModel, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            related: CustomerEloquentModel::class,
            foreignKey: CustomerId::getDatabaseTableColumnName(),
            relation: DealRelationship::Customer->value,
        )->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<ContactEloquentModel, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(
            related: ContactEloquentModel::class,
            foreignKey: ContactId::getDatabaseTableColumnName(),
            relation: DealRelationship::Contact->value,
        )->withoutGlobalScopes();
    }

    /**
     * @return BelongsTo<UserEloquentModel, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(
            related: UserEloquentModel::class,
            foreignKey: OwnerId::getDatabaseTableColumnName(),
            relation: DealRelationship::Owner->value,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            CustomFieldValues::getDatabaseTableColumnName() => 'array',
            AmountInCents::getDatabaseTableColumnName() => 'integer',
            Probability::getDatabaseTableColumnName() => 'integer',
            Position::getDatabaseTableColumnName() => 'integer',
        ];
    }

    protected static function newFactory(): DealFactory
    {
        return DealFactory::new();
    }
}
