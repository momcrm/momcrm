<?php

declare(strict_types=1);

namespace App\UpdateConnection\Factories;

use App\Release\UpdateMethodEnum;
use App\UpdateConnection\Properties\Method;
use App\UpdateConnection\Properties\Settings;
use App\UpdateConnection\UpdateConnectionEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UpdateConnectionEloquentModel>
 */
final class UpdateConnectionFactory extends Factory
{
    protected $model = UpdateConnectionEloquentModel::class;

    /**
     * A Railway project token.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            Method::getDatabaseTableColumnName() => UpdateMethodEnum::Railway->value,
            Settings::getDatabaseTableColumnName() => ['project' => 'momcrm', 'environment' => 'production'],
            UpdateConnectionEloquentModel::CREDENTIALS => [UpdateConnectionEloquentModel::TOKEN => 'railway-token'],
        ];
    }

    /**
     * A Coolify API token for the application at coolify.example.com.
     */
    public function coolify(): static
    {
        return $this->state([
            Method::getDatabaseTableColumnName() => UpdateMethodEnum::Coolify->value,
            Settings::getDatabaseTableColumnName() => [
                'url' => 'https://coolify.example.com',
                'application' => 'app-uuid',
                'name' => 'momcrm',
            ],
            UpdateConnectionEloquentModel::CREDENTIALS => [UpdateConnectionEloquentModel::TOKEN => '1|coolify-token'],
        ]);
    }
}
