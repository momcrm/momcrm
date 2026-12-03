<?php

declare(strict_types=1);

namespace App\UpdateConnection;

use App\Shared\Table;
use App\UpdateConnection\Factories\UpdateConnectionFactory;
use App\UpdateConnection\Properties\Id;
use App\UpdateConnection\Properties\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The credentials are encrypted with the app key and hidden, so they stay out
 * of arrays and JSON.
 *
 * @property string|null $connected_by_id
 * @property CarbonImmutable|null $created_at
 * @property array<string, mixed> $credentials
 * @property string $host
 * @property string $id
 * @property array<string, mixed>|null $settings
 * @property CarbonImmutable|null $updated_at
 */
final class UpdateConnectionEloquentModel extends Model
{
    /** @use HasFactory<UpdateConnectionFactory> */
    use HasFactory;

    use HasUuids;

    public const string CREDENTIALS = 'credentials';

    /**
     * The one credential every host is reached with.
     */
    public const string TOKEN = 'token';

    protected $guarded = [];

    protected $hidden = [self::CREDENTIALS];

    public function getTable(): string
    {
        return Table::UpdateConnections->value;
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
            self::CREDENTIALS => 'encrypted:array',
            Settings::getDatabaseTableColumnName() => 'array',
        ];
    }

    protected static function newFactory(): UpdateConnectionFactory
    {
        return UpdateConnectionFactory::new();
    }
}
