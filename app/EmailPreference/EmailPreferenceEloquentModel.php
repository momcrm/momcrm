<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\AuditLog\AuditObserver;
use App\AuditLog\Contracts\Auditable;
use App\EmailPreference\Factories\EmailPreferenceFactory;
use App\EmailPreference\Properties\Id;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether the person behind an email address wants a team's marketing
 * emails. It is found by its token from the public page, so it is not scoped
 * to the signed-in team. Every change is kept in the audit log, with the
 * address it was made from, as the record of what the person asked for; the
 * token is left out of it.
 *
 * @property string|null $changed_by
 * @property CarbonImmutable|null $created_at
 * @property string $email
 * @property string $id
 * @property string|null $source
 * @property string|null $status
 * @property CarbonImmutable|null $status_changed_at
 * @property string $team_id
 * @property string $token
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy(AuditObserver::class)]
final class EmailPreferenceEloquentModel extends Model implements Auditable
{
    /** @use HasFactory<EmailPreferenceFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    protected $hidden = ['token'];

    public function auditTeamId(): string
    {
        return $this->team_id;
    }

    public function getTable(): string
    {
        return Table::EmailPreferences->value;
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
            'status_changed_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): EmailPreferenceFactory
    {
        return EmailPreferenceFactory::new();
    }
}
