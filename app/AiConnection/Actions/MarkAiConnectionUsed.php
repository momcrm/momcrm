<?php

declare(strict_types=1);

namespace App\AiConnection\Actions;

use App\AiConnection\AiConnection;
use App\AiConnection\AiConnectionEloquentModel;
use App\AiConnection\Properties\LastUsedAt;
use Carbon\CarbonImmutable;

/**
 * Keeps when an app last asked for something, at most once a minute: an app
 * can ask many times while it answers one question.
 */
final readonly class MarkAiConnectionUsed
{
    public function __construct(
        private AiConnection $connection,
    ) {}

    public function __invoke(): void
    {
        $lastUsedAt = $this->connection->getLastUsedAt()->toNullableCarbon();

        if ($lastUsedAt !== null && $lastUsedAt->isAfter(CarbonImmutable::now()->subMinute())) {
            return;
        }

        AiConnectionEloquentModel::query()
            ->whereKey($this->connection->getId()->toString())
            ->update([LastUsedAt::getDatabaseTableColumnName() => CarbonImmutable::now()]);
    }

    public static function fromAiConnection(AiConnection $connection): void
    {
        new self($connection)->handle();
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
