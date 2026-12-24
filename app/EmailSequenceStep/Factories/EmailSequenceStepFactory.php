<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Factories;

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepConditionEnum;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\EmailSequenceStep\Properties\Body;
use App\EmailSequenceStep\Properties\Condition;
use App\EmailSequenceStep\Properties\ConditionScore;
use App\EmailSequenceStep\Properties\ConditionStepId;
use App\EmailSequenceStep\Properties\DelayMinutes;
use App\EmailSequenceStep\Properties\Position;
use App\EmailSequenceStep\Properties\SequenceId;
use App\EmailSequenceStep\Properties\Subject;
use App\EmailSequenceStep\Properties\TeamId;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailSequenceStepEloquentModel>
 */
final class EmailSequenceStepFactory extends Factory
{
    protected $model = EmailSequenceStepEloquentModel::class;

    /**
     * A sequence's first step, sent as soon as someone joins. Make it
     * `of()` a sequence so both are in one team.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            SequenceId::getDatabaseTableColumnName() => EmailSequenceEloquentModel::factory(),
            TeamId::getDatabaseTableColumnName() => fn (array $attributes): mixed => EmailSequenceEloquentModel::query()
                ->withoutGlobalScopes()
                ->whereKey($attributes[SequenceId::getDatabaseTableColumnName()])
                ->value('team_id'),
            Position::getDatabaseTableColumnName() => 0,
            DelayMinutes::getDatabaseTableColumnName() => 0,
            Subject::getDatabaseTableColumnName() => fake()->sentence(4),
            Body::getDatabaseTableColumnName() => fake()->paragraph(),
        ];
    }

    /**
     * A step of the sequence at a position, sent so many minutes after
     * the one before it.
     */
    public function of(EmailSequenceEloquentModel $sequence, int $position = 0, int $delayMinutes = 0): self
    {
        return $this->state([
            SequenceId::getDatabaseTableColumnName() => $sequence->id,
            TeamId::getDatabaseTableColumnName() => $sequence->team_id,
            Position::getDatabaseTableColumnName() => $position,
            DelayMinutes::getDatabaseTableColumnName() => $delayMinutes,
        ]);
    }

    /**
     * Sent only to those the condition holds for: one about an earlier
     * step of the sequence, or about an email score.
     */
    public function onlyIf(EmailSequenceStepConditionEnum $condition, ?EmailSequenceStepEloquentModel $earlier = null, ?int $score = null): self
    {
        return $this->state([
            Condition::getDatabaseTableColumnName() => $condition->value,
            ConditionStepId::getDatabaseTableColumnName() => $earlier?->id,
            ConditionScore::getDatabaseTableColumnName() => $score,
        ]);
    }
}
