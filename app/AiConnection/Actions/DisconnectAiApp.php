<?php

declare(strict_types=1);

namespace App\AiConnection\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\AiConnection\AiConnection;
use App\AiConnection\AiConnectionCollection;
use App\AiConnection\AiConnectionEloquentModel;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/**
 * Disconnects an AI app: whatever it was given to get in stops working at
 * once, and it has to ask again.
 */
final readonly class DisconnectAiApp
{
    public function __construct(
        private AiConnection $connection,
    ) {}

    public function __invoke(): void
    {
        DB::transaction(function (): void {
            $userId = $this->connection->getUserId()->toString();
            $clientId = $this->connection->getClientId()->toString();

            AiConnectionEloquentModel::query()
                ->whereKey($this->connection->getId()->toString())
                ->delete();

            $tokens = Passport::token()->newQuery()->where('user_id', $userId)->where('client_id', $clientId);

            Passport::refreshToken()->newQuery()
                ->whereIn('access_token_id', $tokens->clone()->select('id'))
                ->update(['revoked' => true]);
            $tokens->update(['revoked' => true]);
            Passport::authCode()->newQuery()->where('user_id', $userId)->where('client_id', $clientId)->update(['revoked' => true]);

            // Starts the time after which PruneAiApps forgets the app.
            Passport::client()->newQuery()->whereKey($clientId)->update(['updated_at' => now()]);

            RecordActivity::for(
                type: ActivityTypeEnum::AiAppDisconnected,
                userId: $userId,
                details: ['name' => $this->connection->getName()->toString()],
            );
        });
    }

    public static function fromAiConnection(AiConnection $connection): void
    {
        new self($connection)->handle();
    }

    public static function fromAiConnections(AiConnectionCollection $connections): void
    {
        DB::transaction(function () use ($connections): void {
            foreach ($connections as $connection) {
                self::fromAiConnection($connection);
            }
        });
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
