<?php

declare(strict_types=1);

namespace App\AiConnection\Factories;

use App\AiConnection\AiConnectionEloquentModel;
use App\AiConnection\Properties\CanWrite;
use App\AiConnection\Properties\ClientId;
use App\AiConnection\Properties\Name;
use App\AiConnection\Properties\TeamId;
use App\AiConnection\Properties\UserId;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Laravel\Passport\Client;

/**
 * @extends Factory<AiConnectionEloquentModel>
 */
final class AiConnectionFactory extends Factory
{
    protected $model = AiConnectionEloquentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            UserId::getDatabaseTableColumnName() => UserEloquentModel::factory(),
            TeamId::getDatabaseTableColumnName() => TeamEloquentModel::factory(),
            ClientId::getDatabaseTableColumnName() => Client::factory()->asPublic(),
            CanWrite::getDatabaseTableColumnName() => false,
            Name::getDatabaseTableColumnName() => 'Claude',
        ];
    }
}
