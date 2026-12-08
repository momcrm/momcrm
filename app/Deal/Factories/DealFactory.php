<?php

declare(strict_types=1);

namespace App\Deal\Factories;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Deal\DealEloquentModel;
use App\Deal\DealStatusCategoryEnum;
use App\Deal\Properties\AmountInCents;
use App\Deal\Properties\ContactId;
use App\Deal\Properties\Currency;
use App\Deal\Properties\CustomerId;
use App\Deal\Properties\ExpectedCloseOn;
use App\Deal\Properties\Name;
use App\Deal\Properties\OwnerId;
use App\Deal\Properties\Position;
use App\Deal\Properties\Probability;
use App\Deal\Properties\StatusId;
use App\Deal\Properties\TeamId;
use App\Shared\CurrencyEnum;
use App\Shared\Types;
use App\Team\TeamEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DealEloquentModel>
 */
final class DealFactory extends Factory
{
    protected $model = DealEloquentModel::class;

    /**
     * A new deal in the team's default open status, with no company or
     * contact.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            Name::getDatabaseTableColumnName() => fake()->company(),
            CustomerId::getDatabaseTableColumnName() => null,
            ContactId::getDatabaseTableColumnName() => null,
            OwnerId::getDatabaseTableColumnName() => null,
            AmountInCents::getDatabaseTableColumnName() => fake()->numberBetween(1_000, 50_000) * 100,
            Currency::getDatabaseTableColumnName() => CurrencyEnum::default()->value,
            Probability::getDatabaseTableColumnName() => 10,
            ExpectedCloseOn::getDatabaseTableColumnName() => null,
            StatusId::getDatabaseTableColumnName() => fn (array $attributes): ?string => FindChoice::defaultForTeam(Types::string($attributes[TeamId::getDatabaseTableColumnName()]), ChoiceListEnum::DealStatus, DealStatusCategoryEnum::Open->value)->getId()->toNullableString(),
            Position::getDatabaseTableColumnName() => 0,
        ];
    }

    /**
     * In the team's deal status with this name, such as "Proposal".
     */
    public function inStatus(string $name): self
    {
        return $this->state([
            StatusId::getDatabaseTableColumnName() => fn (array $attributes): ?string => FindChoice::byNameForTeam(Types::string($attributes[TeamId::getDatabaseTableColumnName()]), ChoiceListEnum::DealStatus, $name)->getId()->toNullableString(),
        ]);
    }
}
