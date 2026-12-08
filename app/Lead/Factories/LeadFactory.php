<?php

declare(strict_types=1);

namespace App\Lead\Factories;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Lead\LeadEloquentModel;
use App\Lead\LeadStatusCategoryEnum;
use App\Lead\Properties\ConvertedAt;
use App\Lead\Properties\Email;
use App\Lead\Properties\FirstName;
use App\Lead\Properties\JobTitle;
use App\Lead\Properties\LastName;
use App\Lead\Properties\MobilePhone;
use App\Lead\Properties\Organization;
use App\Lead\Properties\OwnerId;
use App\Lead\Properties\Position;
use App\Lead\Properties\StatusId;
use App\Lead\Properties\TeamId;
use App\Lead\Properties\Website;
use App\Shared\Types;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadEloquentModel>
 */
final class LeadFactory extends Factory
{
    protected $model = LeadEloquentModel::class;

    /**
     * A new lead in the team's default open status.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            FirstName::getDatabaseTableColumnName() => fake()->firstName(),
            LastName::getDatabaseTableColumnName() => fake()->lastName(),
            Email::getDatabaseTableColumnName() => fake()->safeEmail(),
            MobilePhone::getDatabaseTableColumnName() => null,
            JobTitle::getDatabaseTableColumnName() => fake()->jobTitle(),
            Organization::getDatabaseTableColumnName() => fake()->company(),
            Website::getDatabaseTableColumnName() => null,
            OwnerId::getDatabaseTableColumnName() => null,
            StatusId::getDatabaseTableColumnName() => fn (array $attributes): ?string => FindChoice::defaultForTeam(Types::string($attributes[TeamId::getDatabaseTableColumnName()]), ChoiceListEnum::LeadStatus, LeadStatusCategoryEnum::Open->value)->getId()->toNullableString(),
            Position::getDatabaseTableColumnName() => 0,
        ];
    }

    /**
     * Converted into a deal a day ago.
     */
    public function converted(): self
    {
        return $this->state([ConvertedAt::getDatabaseTableColumnName() => now()->subDay()]);
    }

    /**
     * In the team's lead status with this name, such as "Contacted".
     */
    public function inStatus(string $name): self
    {
        return $this->state([
            StatusId::getDatabaseTableColumnName() => fn (array $attributes): ?string => FindChoice::byNameForTeam(Types::string($attributes[TeamId::getDatabaseTableColumnName()]), ChoiceListEnum::LeadStatus, $name)->getId()->toNullableString(),
        ]);
    }
}
