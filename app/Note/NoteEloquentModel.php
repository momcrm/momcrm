<?php

declare(strict_types=1);

namespace App\Note;

use App\Note\Factories\NoteFactory;
use App\Note\Properties\Id;
use App\Note\Properties\SubjectId;
use App\Note\Properties\SubjectType;
use App\Note\Properties\UserId;
use App\Shared\Table;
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
 * A note written about a lead or a deal.
 *
 * @property string $body
 * @property CarbonImmutable|null $created_at
 * @property string $id
 * @property string $subject_id
 * @property string $subject_type
 * @property string $team_id
 * @property string|null $title
 * @property CarbonImmutable|null $updated_at
 * @property string|null $user_id
 */
#[ScopedBy(CurrentTeamScope::class)]
final class NoteEloquentModel extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Table::Notes->value;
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
            name: NoteRelationship::Subject->value,
            type: SubjectType::getDatabaseTableColumnName(),
            id: SubjectId::getDatabaseTableColumnName(),
        );
    }

    /**
     * @return BelongsTo<UserEloquentModel, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(
            related: UserEloquentModel::class,
            foreignKey: UserId::getDatabaseTableColumnName(),
            relation: NoteRelationship::Author->value,
        );
    }

    protected static function newFactory(): NoteFactory
    {
        return NoteFactory::new();
    }
}
