<?php

declare(strict_types=1);

namespace App\SlaPolicy\Actions;

use App\SlaPolicy\SlaPolicy;
use App\SlaPolicy\SlaPolicyEloquentModel;

/**
 * Deletes a policy. Its companies fall back to the default, and tickets keep
 * the due times they have.
 */
final readonly class DeleteSlaPolicy
{
    public function __construct(
        private SlaPolicy $policy,
    ) {}

    public function __invoke(): void
    {
        SlaPolicyEloquentModel::query()
            ->withoutGlobalScopes()
            ->find($this->policy->getId()->toString())
            ?->delete();
    }

    public static function fromSlaPolicy(SlaPolicy $policy): void
    {
        new self($policy)->handle();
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
