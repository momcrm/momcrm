<?php

declare(strict_types=1);

namespace App\AiConnection\Actions;

use App\AiConnection\AiConnectionEloquentModel;
use App\AiConnection\Properties\ClientId;
use App\Shared\Types;
use Carbon\CarbonImmutable;
use Laravel\Passport\Passport;

/**
 * Forgets the apps that registered themselves and that nobody has connected
 * for a while. Anyone can register an app, so without this the list only
 * grows. One that comes back registers again.
 */
final readonly class PruneAiApps
{
    private const int DAYS = 30;

    public function __invoke(): int
    {
        return Types::int(Passport::client()->newQuery()
            ->where('updated_at', '<', CarbonImmutable::now()->subDays(self::DAYS))
            ->whereNotIn('id', AiConnectionEloquentModel::query()->select(ClientId::getDatabaseTableColumnName()))
            ->delete());
    }

    public static function run(): int
    {
        return new self()->handle();
    }

    public function handle(): int
    {
        return $this->__invoke();
    }

    public function execute(): int
    {
        return $this->__invoke();
    }
}
