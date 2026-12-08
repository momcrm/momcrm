<?php

declare(strict_types=1);

namespace App\LeadForm\Factories;

use App\LeadForm\LeadFormEloquentModel;
use App\LeadForm\Properties\IsEnabled;
use App\LeadForm\Properties\TeamId;
use App\LeadForm\Properties\Token;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadFormEloquentModel>
 */
final class LeadFormFactory extends Factory
{
    protected $model = LeadFormEloquentModel::class;

    /**
     * A new team's form, turned on, asking for the default fields.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Token::getDatabaseTableColumnName() => Token::generate(),
            IsEnabled::getDatabaseTableColumnName() => true,
        ];
    }

    /**
     * Turned off, so its address is not found.
     */
    public function disabled(): self
    {
        return $this->state([IsEnabled::getDatabaseTableColumnName() => false]);
    }
}
