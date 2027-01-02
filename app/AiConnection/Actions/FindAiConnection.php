<?php

declare(strict_types=1);

namespace App\AiConnection\Actions;

use App\AiConnection\AiConnection;
use App\AiConnection\AiConnectionCollection;
use App\AiConnection\AiConnectionEloquentModel;
use App\AiConnection\Properties\ClientId;
use App\AiConnection\Properties\CreatedAt;
use App\AiConnection\Properties\Id;
use App\AiConnection\Properties\TeamId;
use App\AiConnection\Properties\UserId;

final class FindAiConnection
{
    public static function byIdForUser(string $id, string $userId): AiConnection
    {
        return AiConnection::fromEloquentModel(AiConnectionEloquentModel::query()
            ->where(Id::getDatabaseTableColumnName(), $id)
            ->where(UserId::getDatabaseTableColumnName(), $userId)
            ->first());
    }

    /**
     * The connection an app is using: an app and a person have at most one.
     */
    public static function forApp(string $clientId, string $userId): AiConnection
    {
        return AiConnection::fromEloquentModel(AiConnectionEloquentModel::query()
            ->where(ClientId::getDatabaseTableColumnName(), $clientId)
            ->where(UserId::getDatabaseTableColumnName(), $userId)
            ->first());
    }

    /**
     * The apps someone connected, newest first, in every team or just one.
     */
    public static function allForUser(string $userId, ?string $teamId = null): AiConnectionCollection
    {
        return AiConnection::collect(AiConnectionEloquentModel::query()
            ->where(UserId::getDatabaseTableColumnName(), $userId)
            ->when($teamId, fn ($query, string $teamId) => $query->where(TeamId::getDatabaseTableColumnName(), $teamId))
            ->latest(CreatedAt::getDatabaseTableColumnName())
            ->get()
            ->all(), 'fromEloquentModel');
    }

    /**
     * Every app that anyone connected to the team.
     */
    public static function allForTeam(string $teamId): AiConnectionCollection
    {
        return AiConnection::collect(AiConnectionEloquentModel::query()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->get()
            ->all(), 'fromEloquentModel');
    }
}
