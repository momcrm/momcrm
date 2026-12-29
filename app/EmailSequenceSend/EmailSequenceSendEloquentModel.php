<?php

declare(strict_types=1);

namespace App\EmailSequenceSend;

use App\EmailSequenceSend\Factories\EmailSequenceSendFactory;
use App\EmailSequenceSend\Properties\Id;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One email of a sequence that went to someone. It is not scoped to the
 * current team: the queue writes it and the person it went to reaches it
 * by its token, neither of whom is signed in. Nor is it audited.
 *
 * @property CarbonImmutable|null $clicked_at
 * @property int $clicks
 * @property CarbonImmutable|null $created_at
 * @property string $email_sequence_id
 * @property string $email_sequence_member_id
 * @property string $email_sequence_step_id
 * @property string|null $error
 * @property string|null $feedback
 * @property string $id
 * @property CarbonImmutable|null $opened_at
 * @property int $opens
 * @property CarbonImmutable|null $sent_at
 * @property string $status
 * @property string $team_id
 * @property string $token
 * @property CarbonImmutable|null $updated_at
 */
final class EmailSequenceSendEloquentModel extends Model
{
    /** @use HasFactory<EmailSequenceSendFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    protected $hidden = ['token'];

    public function getTable(): string
    {
        return Table::EmailSequenceSends->value;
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

    protected static function newFactory(): EmailSequenceSendFactory
    {
        return EmailSequenceSendFactory::new();
    }
}
