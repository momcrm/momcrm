<?php

declare(strict_types=1);

namespace App\AiConnection;

use App\AiConnection\Factories\AiConnectionFactory;
use App\AiConnection\Properties\CanWrite;
use App\AiConnection\Properties\Id;
use App\AiConnection\Properties\LastUsedAt;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Personal, and looked up before anyone's team is known, so it isn't limited
 * to the current team. Connecting and disconnecting are in the person's
 * account activity instead of the audit trail.
 *
 * @property bool $can_write
 * @property string $client_id
 * @property CarbonImmutable|null $created_at
 * @property string $id
 * @property CarbonImmutable|null $last_used_at
 * @property string $name
 * @property string $team_id
 * @property CarbonImmutable|null $updated_at
 * @property string $user_id
 */
final class AiConnectionEloquentModel extends Model
{
    /** @use HasFactory<AiConnectionFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Table::AiConnections->value;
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
            CanWrite::getDatabaseTableColumnName() => 'boolean',
            LastUsedAt::getDatabaseTableColumnName() => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): AiConnectionFactory
    {
        return AiConnectionFactory::new();
    }
}
