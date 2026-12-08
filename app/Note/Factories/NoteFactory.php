<?php

declare(strict_types=1);

namespace App\Note\Factories;

use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Note\NoteEloquentModel;
use App\Note\Properties\Body;
use App\Note\Properties\SubjectId;
use App\Note\Properties\SubjectType;
use App\Note\Properties\TeamId;
use App\Note\Properties\Title;
use App\Shared\MorphMapKeyEnum;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NoteEloquentModel>
 */
final class NoteFactory extends Factory
{
    protected $model = NoteEloquentModel::class;

    /**
     * A short note with a title, on a new lead.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => fn (array $attributes): string => LeadEloquentModel::factory()->create()->team_id,
            SubjectType::getDatabaseTableColumnName() => MorphMapKeyEnum::Lead->value,
            SubjectId::getDatabaseTableColumnName() => fn (array $attributes): string => LeadEloquentModel::factory()->create(['team_id' => $attributes[TeamId::getDatabaseTableColumnName()]])->id,
            Title::getDatabaseTableColumnName() => fake()->sentence(3),
            Body::getDatabaseTableColumnName() => '<p>'.fake()->sentence().'</p>',
        ];
    }

    /**
     * About this lead, in its team.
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
     * About this deal, in its team.
     */
    public function forDeal(DealEloquentModel $deal): self
    {
        return $this->state([
            TeamId::getDatabaseTableColumnName() => $deal->team_id,
            SubjectType::getDatabaseTableColumnName() => MorphMapKeyEnum::Deal->value,
            SubjectId::getDatabaseTableColumnName() => $deal->id,
        ]);
    }
}
