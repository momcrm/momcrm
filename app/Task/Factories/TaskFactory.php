<?php

declare(strict_types=1);

namespace App\Task\Factories;

use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Shared\MorphMapKeyEnum;
use App\Task\Properties\AssigneeId;
use App\Task\Properties\CompletedAt;
use App\Task\Properties\DueOn;
use App\Task\Properties\Priority;
use App\Task\Properties\Status;
use App\Task\Properties\SubjectId;
use App\Task\Properties\SubjectType;
use App\Task\Properties\TeamId;
use App\Task\Properties\Title;
use App\Task\TaskEloquentModel;
use App\Task\TaskPriorityEnum;
use App\Task\TaskStatusEnum;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskEloquentModel>
 */
final class TaskFactory extends Factory
{
    protected $model = TaskEloquentModel::class;

    /**
     * An open task, due on no day and for nobody, on a new lead.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => fn (array $attributes): string => LeadEloquentModel::factory()->create()->team_id,
            SubjectType::getDatabaseTableColumnName() => MorphMapKeyEnum::Lead->value,
            SubjectId::getDatabaseTableColumnName() => fn (array $attributes): string => LeadEloquentModel::factory()->create(['team_id' => $attributes[TeamId::getDatabaseTableColumnName()]])->id,
            Title::getDatabaseTableColumnName() => fake()->sentence(4),
            Status::getDatabaseTableColumnName() => TaskStatusEnum::Todo->value,
            Priority::getDatabaseTableColumnName() => TaskPriorityEnum::Medium->value,
            DueOn::getDatabaseTableColumnName() => null,
            AssigneeId::getDatabaseTableColumnName() => null,
        ];
    }

    /**
     * On this lead, in its team.
     */
    public function forLead(LeadEloquentModel $lead): self
    {
        return $this->state([
            TeamId::getDatabaseTableColumnName() => $lead->team_id,
            SubjectType::getDatabaseTableColumnName() => MorphMapKeyEnum::Lead->value,
            SubjectId::getDatabaseTableColumnName() => $lead->id,
        ]);
    }

    /**
     * On this deal, in its team.
     */
    public function forDeal(DealEloquentModel $deal): self
    {
        return $this->state([
            TeamId::getDatabaseTableColumnName() => $deal->team_id,
            SubjectType::getDatabaseTableColumnName() => MorphMapKeyEnum::Deal->value,
            SubjectId::getDatabaseTableColumnName() => $deal->id,
        ]);
    }

    /**
     * Done a day ago.
     */
    public function done(): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => TaskStatusEnum::Done->value,
            CompletedAt::getDatabaseTableColumnName() => now()->subDay(),
        ]);
    }
}
