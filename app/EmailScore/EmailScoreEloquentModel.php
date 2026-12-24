<?php

declare(strict_types=1);

namespace App\EmailScore;

use App\EmailScore\Factories\EmailScoreFactory;
use App\EmailScore\Properties\Id;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An address's email score with a team. It is not scoped to the current
 * team: it goes up when someone opens an email or follows a link in one,
 * and they are not signed in. Nor is it audited: it changes with every
 * email read.
 *
 * @property CarbonImmutable|null $created_at
 * @property string $email
 * @property string $id
 * @property int $score
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 */
final class EmailScoreEloquentModel extends Model
{
    /** @use HasFactory<EmailScoreFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Table::EmailScores->value;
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
            'score' => 'integer',
        ];
    }

    protected static function newFactory(): EmailScoreFactory
    {
        return EmailScoreFactory::new();
    }
}
