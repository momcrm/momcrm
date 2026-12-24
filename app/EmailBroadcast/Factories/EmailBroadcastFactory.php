<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Factories;

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Properties\Body;
use App\EmailBroadcast\Properties\FinishedAt;
use App\EmailBroadcast\Properties\ScheduledAt;
use App\EmailBroadcast\Properties\SegmentId;
use App\EmailBroadcast\Properties\SegmentName;
use App\EmailBroadcast\Properties\StartedAt;
use App\EmailBroadcast\Properties\Status;
use App\EmailBroadcast\Properties\Subject;
use App\EmailBroadcast\Properties\TeamId;
use App\Segment\SegmentEloquentModel;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailBroadcastEloquentModel>
 */
final class EmailBroadcastFactory extends Factory
{
    protected $model = EmailBroadcastEloquentModel::class;

    /**
     * A written draft with no segment picked yet.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Subject::getDatabaseTableColumnName() => fake()->sentence(4),
            Body::getDatabaseTableColumnName() => fake()->paragraph(),
            Status::getDatabaseTableColumnName() => EmailBroadcastStatusEnum::Draft->value,
        ];
    }

    /**
     * Going to a segment, which is made in the broadcast's own team.
     */
    public function to(SegmentEloquentModel $segment): self
    {
        return $this->state([
            TeamId::getDatabaseTableColumnName() => $segment->team_id,
            SegmentId::getDatabaseTableColumnName() => $segment->id,
        ]);
    }

    public function scheduled(?string $at = null): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailBroadcastStatusEnum::Scheduled->value,
            ScheduledAt::getDatabaseTableColumnName() => $at ?? now()->addDay(),
        ]);
    }

    public function sending(): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailBroadcastStatusEnum::Sending->value,
            SegmentName::getDatabaseTableColumnName() => 'Newsletter',
            StartedAt::getDatabaseTableColumnName() => now(),
        ]);
    }

    public function sent(): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailBroadcastStatusEnum::Sent->value,
            SegmentName::getDatabaseTableColumnName() => 'Newsletter',
            StartedAt::getDatabaseTableColumnName() => now()->subMinutes(5),
            FinishedAt::getDatabaseTableColumnName() => now(),
        ]);
    }
}
