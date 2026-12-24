<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Factories;

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use App\EmailSequenceMember\Properties\Email;
use App\EmailSequenceMember\Properties\FinishedAt;
use App\EmailSequenceMember\Properties\FirstName;
use App\EmailSequenceMember\Properties\LastName;
use App\EmailSequenceMember\Properties\NextSendAt;
use App\EmailSequenceMember\Properties\Position;
use App\EmailSequenceMember\Properties\SeenAt;
use App\EmailSequenceMember\Properties\SequenceId;
use App\EmailSequenceMember\Properties\Status;
use App\EmailSequenceMember\Properties\StopReason;
use App\EmailSequenceMember\Properties\TeamId;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailSequenceMemberEloquentModel>
 */
final class EmailSequenceMemberFactory extends Factory
{
    protected $model = EmailSequenceMemberEloquentModel::class;

    /**
     * Someone who has just joined and whose first email is due. Make it
     * `of()` a sequence so both are in one team.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            SequenceId::getDatabaseTableColumnName() => EmailSequenceEloquentModel::factory()->active(),
            TeamId::getDatabaseTableColumnName() => fn (array $attributes): mixed => EmailSequenceEloquentModel::query()
                ->withoutGlobalScopes()
                ->whereKey($attributes[SequenceId::getDatabaseTableColumnName()])
                ->value('team_id'),
            Email::getDatabaseTableColumnName() => fake()->unique()->safeEmail(),
            FirstName::getDatabaseTableColumnName() => fake()->firstName(),
            LastName::getDatabaseTableColumnName() => fake()->lastName(),
            Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Active->value,
            Position::getDatabaseTableColumnName() => 0,
            NextSendAt::getDatabaseTableColumnName() => now(),
            // Found in the segment at the look before this one.
            SeenAt::getDatabaseTableColumnName() => now()->subMinutes(10),
        ];
    }

    public function of(EmailSequenceEloquentModel $sequence): self
    {
        return $this->state([
            SequenceId::getDatabaseTableColumnName() => $sequence->id,
            TeamId::getDatabaseTableColumnName() => $sequence->team_id,
        ]);
    }

    /**
     * Has had the last email of a sequence of so many steps.
     */
    public function finished(int $steps = 1): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Finished->value,
            Position::getDatabaseTableColumnName() => $steps,
            NextSendAt::getDatabaseTableColumnName() => null,
            FinishedAt::getDatabaseTableColumnName() => now(),
        ]);
    }

    public function stopped(EmailSequenceStopReasonEnum $reason = EmailSequenceStopReasonEnum::Left): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Stopped->value,
            StopReason::getDatabaseTableColumnName() => $reason->value,
            FinishedAt::getDatabaseTableColumnName() => now(),
        ]);
    }
}
