<?php

declare(strict_types=1);

namespace App\EmailSequence\Factories;

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\EmailSequence\Properties\Name;
use App\EmailSequence\Properties\SegmentId;
use App\EmailSequence\Properties\StartedAt;
use App\EmailSequence\Properties\Status;
use App\EmailSequence\Properties\TeamId;
use App\Segment\SegmentEloquentModel;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailSequenceEloquentModel>
 */
final class EmailSequenceFactory extends Factory
{
    protected $model = EmailSequenceEloquentModel::class;

    /**
     * A draft with no segment picked and no steps yet.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Name::getDatabaseTableColumnName() => fake()->words(2, true),
            Status::getDatabaseTableColumnName() => EmailSequenceStatusEnum::Draft->value,
        ];
    }

    /**
     * For a segment's people, and in the segment's own team.
     */
    public function to(SegmentEloquentModel $segment): self
    {
        return $this->state([
            TeamId::getDatabaseTableColumnName() => $segment->team_id,
            SegmentId::getDatabaseTableColumnName() => $segment->id,
        ]);
    }

    public function active(): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailSequenceStatusEnum::Active->value,
            StartedAt::getDatabaseTableColumnName() => now(),
        ]);
    }

    public function paused(): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailSequenceStatusEnum::Paused->value,
            StartedAt::getDatabaseTableColumnName() => now()->subDay(),
        ]);
    }
}
