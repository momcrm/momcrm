<?php

declare(strict_types=1);

namespace App\AiConnection\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\AiConnection\AiConnection;
use App\AiConnection\AiConnectionEloquentModel;
use App\AiConnection\Properties\CanWrite;
use App\AiConnection\Properties\ClientId;
use App\AiConnection\Properties\Name;
use App\AiConnection\Properties\TeamId;
use App\AiConnection\Properties\UserId;

/**
 * Connects an AI app for someone, to one of their teams. Connecting the same
 * app again moves it to the team they choose this time.
 */
final readonly class ConnectAiApp
{
    public function __construct(
        private AiConnection $connection,
    ) {}

    public function __invoke(): AiConnection
    {
        $model = AiConnectionEloquentModel::query()->updateOrCreate([
            UserId::getDatabaseTableColumnName() => $this->connection->getUserId()->toString(),
            ClientId::getDatabaseTableColumnName() => $this->connection->getClientId()->toString(),
        ], [
            TeamId::getDatabaseTableColumnName() => $this->connection->getTeamId()->toString(),
            CanWrite::getDatabaseTableColumnName() => $this->connection->getCanWrite()->toBoolean(),
            Name::getDatabaseTableColumnName() => $this->connection->getName()->toString(),
        ]);

        RecordActivity::for(
            type: ActivityTypeEnum::AiAppConnected,
            userId: $model->user_id,
            details: ['name' => $model->name],
        );

        return AiConnection::fromEloquentModel($model->refresh());
    }

    public static function fromAiConnection(AiConnection $connection): AiConnection
    {
        return new self($connection)->handle();
    }

    public function handle(): AiConnection
    {
        return $this->__invoke();
    }

    public function execute(): AiConnection
    {
        return $this->__invoke();
    }
}
