<?php

declare(strict_types=1);

namespace App\EmailScore\Factories;

use App\EmailScore\EmailScoreEloquentModel;
use App\EmailScore\Properties\Email;
use App\EmailScore\Properties\Score;
use App\EmailScore\Properties\TeamId;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailScoreEloquentModel>
 */
final class EmailScoreFactory extends Factory
{
    protected $model = EmailScoreEloquentModel::class;

    /**
     * An address that has earned a few points with a new team.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Email::getDatabaseTableColumnName() => fake()->unique()->safeEmail(),
            Score::getDatabaseTableColumnName() => 5,
        ];
    }
}
