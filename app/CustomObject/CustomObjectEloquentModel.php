<?php

declare(strict_types=1);

namespace App\CustomObject;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\AuditLog\Contracts\CascadesOnDelete;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\Properties\ObjectId as CustomFieldObjectId;
use App\CustomField\Properties\RelationObjectId as CustomFieldRelationObjectId;
use App\CustomObject\Factories\CustomObjectFactory;
use App\CustomObject\Properties\Id;
use App\Record\Properties\ObjectId as RecordObjectId;
use App\Record\RecordEloquentModel;
use App\Shared\Table;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonImmutable|null $archived_at
 * @property CarbonImmutable|null $created_at
 * @property string|null $description
 * @property int|null $hue
 * @property string|null $icon
 * @property string $id
 * @property string $name
 * @property string $name_plural
 * @property int $position
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
#[ScopedBy(CurrentTeamScope::class)]
final class CustomObjectEloquentModel extends Model implements Auditable, CascadesOnDelete
{
    /** @use HasFactory<CustomObjectFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function cascadesOnDeleteTo(): array
    {
        return [
            RecordEloquentModel::class => RecordObjectId::getDatabaseTableColumnName(),
            CustomFieldEloquentModel::class => [CustomFieldObjectId::getDatabaseTableColumnName(), CustomFieldRelationObjectId::getDatabaseTableColumnName()],
        ];
    }

    public function getTable(): string
    {
        return Table::CustomObjects->value;
    }

    public function getKeyName(): string
    {
        return Id::getDatabaseTableColumnName();
    }

    protected static function newFactory(): CustomObjectFactory
    {
        return CustomObjectFactory::new();
    }
}
