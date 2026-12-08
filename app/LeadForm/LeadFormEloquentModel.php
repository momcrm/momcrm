<?php

declare(strict_types=1);

namespace App\LeadForm;

use App\LeadForm\Factories\LeadFormFactory;
use App\LeadForm\Properties\Id;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A team's public web form for leads. It is found by its token from the
 * public page, so it is not scoped to the signed-in team.
 *
 * @property CarbonImmutable|null $created_at
 * @property array<string, bool>|null $fields
 * @property string $id
 * @property bool $is_enabled
 * @property string|null $owner_id
 * @property string $team_id
 * @property string|null $thank_you_message
 * @property string $token
 * @property CarbonImmutable|null $updated_at
 */
final class LeadFormEloquentModel extends Model
{
    /** @use HasFactory<LeadFormFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Table::LeadForms->value;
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
            'fields' => 'array',
            'is_enabled' => 'boolean',
        ];
    }

    protected static function newFactory(): LeadFormFactory
    {
        return LeadFormFactory::new();
    }
}
