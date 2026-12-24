<?php

declare(strict_types=1);

namespace App\EmailPreference\Factories;

use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\EmailPreference\EmailPreferenceStatusEnum;
use App\EmailPreference\Properties\Email;
use App\EmailPreference\Properties\Source;
use App\EmailPreference\Properties\Status;
use App\EmailPreference\Properties\StatusChangedAt;
use App\EmailPreference\Properties\TeamId;
use App\EmailPreference\Properties\Token;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailPreferenceEloquentModel>
 */
final class EmailPreferenceFactory extends Factory
{
    protected $model = EmailPreferenceEloquentModel::class;

    /**
     * An address nobody has said anything about yet: it only has its link.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Email::getDatabaseTableColumnName() => fake()->unique()->safeEmail(),
            Token::getDatabaseTableColumnName() => Token::generate(),
        ];
    }

    public function subscribed(EmailPreferenceSourceEnum $source = EmailPreferenceSourceEnum::Person): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailPreferenceStatusEnum::Subscribed->value,
            Source::getDatabaseTableColumnName() => $source->value,
            StatusChangedAt::getDatabaseTableColumnName() => now(),
        ]);
    }

    public function unsubscribed(EmailPreferenceSourceEnum $source = EmailPreferenceSourceEnum::Person): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailPreferenceStatusEnum::Unsubscribed->value,
            Source::getDatabaseTableColumnName() => $source->value,
            StatusChangedAt::getDatabaseTableColumnName() => now(),
        ]);
    }
}
