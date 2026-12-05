<?php

declare(strict_types=1);

namespace App\SlaPolicy\Factories;

use App\SlaPolicy\Properties\IsDefault;
use App\SlaPolicy\Properties\Name;
use App\SlaPolicy\Properties\Targets;
use App\SlaPolicy\Properties\TeamId;
use App\SlaPolicy\Properties\Timezone;
use App\SlaPolicy\Properties\WorkScheduleId;
use App\SlaPolicy\SlaPolicyEloquentModel;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlaPolicyEloquentModel>
 */
final class SlaPolicyFactory extends Factory
{
    protected $model = SlaPolicyEloquentModel::class;

    /**
     * A policy around the clock with no targets. Give it targets with
     * targets(), keyed by priority id.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Name::getDatabaseTableColumnName() => 'Standard',
            IsDefault::getDatabaseTableColumnName() => false,
            WorkScheduleId::getDatabaseTableColumnName() => null,
            Timezone::getDatabaseTableColumnName() => 'UTC',
            Targets::getDatabaseTableColumnName() => [],
        ];
    }

    public function default(): self
    {
        return $this->state([IsDefault::getDatabaseTableColumnName() => true]);
    }

    /**
     * @param  array<string, array{response?: ?int, resolution?: ?int}>  $targets
     */
    public function targets(array $targets): self
    {
        return $this->state([Targets::getDatabaseTableColumnName() => $targets]);
    }
}
