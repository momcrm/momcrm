<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient;

use App\EmailBroadcastRecipient\Factories\EmailBroadcastRecipientFactory;
use App\EmailBroadcastRecipient\Properties\Id;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One address a broadcast goes to. It is not scoped to the current team:
 * the queue sends to it and the people it was sent to reach it by its
 * token, neither of whom is signed in. Nor is it audited: a broadcast makes
 * one row a recipient, and they change as mail goes out and is opened.
 *
 * @property CarbonImmutable|null $clicked_at
 * @property int $clicks
 * @property string|null $company
 * @property CarbonImmutable|null $created_at
 * @property string $email
 * @property string $email_broadcast_id
 * @property string|null $error
 * @property string|null $feedback
 * @property string|null $first_name
 * @property string $id
 * @property string|null $last_name
 * @property CarbonImmutable|null $opened_at
 * @property int $opens
 * @property string|null $record_id
 * @property string|null $record_type
 * @property CarbonImmutable|null $sent_at
 * @property string $status
 * @property string $team_id
 * @property string $token
 * @property CarbonImmutable|null $updated_at
 */
final class EmailBroadcastRecipientEloquentModel extends Model
{
    /** @use HasFactory<EmailBroadcastRecipientFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    protected $hidden = ['token'];

    public function getTable(): string
    {
        return Table::EmailBroadcastRecipients->value;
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
            'sent_at' => 'immutable_datetime',
            'opened_at' => 'immutable_datetime',
            'clicked_at' => 'immutable_datetime',
            'opens' => 'integer',
            'clicks' => 'integer',
        ];
    }

    protected static function newFactory(): EmailBroadcastRecipientFactory
    {
        return EmailBroadcastRecipientFactory::new();
    }
}
