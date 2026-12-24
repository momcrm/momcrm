<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Factories;

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientStatusEnum;
use App\EmailBroadcastRecipient\Properties\BroadcastId;
use App\EmailBroadcastRecipient\Properties\Email;
use App\EmailBroadcastRecipient\Properties\FirstName;
use App\EmailBroadcastRecipient\Properties\LastName;
use App\EmailBroadcastRecipient\Properties\SentAt;
use App\EmailBroadcastRecipient\Properties\Status;
use App\EmailBroadcastRecipient\Properties\TeamId;
use App\EmailBroadcastRecipient\Properties\Token;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailBroadcastRecipientEloquentModel>
 */
final class EmailBroadcastRecipientFactory extends Factory
{
    protected $model = EmailBroadcastRecipientEloquentModel::class;

    /**
     * Someone a broadcast has yet to go to. Make it `of()` a broadcast so
     * both are in one team.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            BroadcastId::getDatabaseTableColumnName() => EmailBroadcastEloquentModel::factory()->sending(),
            TeamId::getDatabaseTableColumnName() => fn (array $attributes): mixed => EmailBroadcastEloquentModel::query()
                ->withoutGlobalScopes()
                ->whereKey($attributes[BroadcastId::getDatabaseTableColumnName()])
                ->value('team_id'),
            Email::getDatabaseTableColumnName() => fake()->unique()->safeEmail(),
            FirstName::getDatabaseTableColumnName() => fake()->firstName(),
            LastName::getDatabaseTableColumnName() => fake()->lastName(),
            Token::getDatabaseTableColumnName() => Token::generate(),
            Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Pending->value,
        ];
    }

    public function of(EmailBroadcastEloquentModel $broadcast): self
    {
        return $this->state([
            BroadcastId::getDatabaseTableColumnName() => $broadcast->id,
            TeamId::getDatabaseTableColumnName() => $broadcast->team_id,
        ]);
    }

    public function sent(): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Sent->value,
            SentAt::getDatabaseTableColumnName() => now(),
        ]);
    }
}
