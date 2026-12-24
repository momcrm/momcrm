<?php

declare(strict_types=1);

namespace App\Segment\Factories;

use App\Segment\Properties\Name;
use App\Segment\Properties\Target;
use App\Segment\Properties\TeamId;
use App\Segment\SegmentEloquentModel;
use App\Segment\SegmentTargetEnum;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SegmentEloquentModel>
 */
final class SegmentFactory extends Factory
{
    protected $model = SegmentEloquentModel::class;

    /**
     * Every lead of a new team: a segment with no filters.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Name::getDatabaseTableColumnName() => fake()->unique()->words(2, true),
            Target::getDatabaseTableColumnName() => SegmentTargetEnum::Lead->value,
        ];
    }

    public function ofContacts(): self
    {
        return $this->state([Target::getDatabaseTableColumnName() => SegmentTargetEnum::Contact->value]);
    }
}
