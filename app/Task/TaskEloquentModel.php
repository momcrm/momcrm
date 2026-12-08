<?php

declare(strict_types=1);

namespace App\Task;

use App\Shared\Table;
use App\Task\Factories\TaskFactory;
use App\Task\Properties\AssigneeId;
use App\Task\Properties\CompletedAt;
use App\Task\Properties\Id;
use App\Task\Properties\SubjectId;
use App\Task\Properties\SubjectType;
use App\Team\Scopes\CurrentTeamScope;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Something to be done about a lead or a deal.
 *
 * @property string|null $assignee_id
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $created_at
 * @property string|null $created_by_id
 * @property string|null $description
 * @property string|null $due_on
 * @property string $id
 * @property string $priority
 * @property string $status
 * @property string $subject_id
 * @property string $subject_type
 * @property string $team_id
 * @property string $title
 * @property CarbonImmutable|null $updated_at
 */
#[ScopedBy(CurrentTeamScope::class)]
final class TaskEloquentModel extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Table::Tasks->value;
    }

    public function getKeyName(): string
    {
        return Id::getDatabaseTableColumnName();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo(
            name: TaskRelationship::Subject->value,
            type: SubjectType::getDatabaseTableColumnName(),
            id: SubjectId::getDatabaseTableColumnName(),
        );
    }

    /**
     * @return BelongsTo<UserEloquentModel, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(
            related: UserEloquentModel::class,
            foreignKey: AssigneeId::getDatabaseTableColumnName(),
            relation: TaskRelationship::Assignee->value,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            CompletedAt::getDatabaseTableColumnName() => 'datetime',
        ];
    }

    protected static function newFactory(): TaskFactory
    {
        return TaskFactory::new();
    }
}
