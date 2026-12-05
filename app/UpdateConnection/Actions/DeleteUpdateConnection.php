<?php

declare(strict_types=1);

namespace App\UpdateConnection\Actions;

use App\Release\UpdateMethodEnum;
use App\UpdateConnection\Properties\Method;
use App\UpdateConnection\UpdateConnectionEloquentModel;

/**
 * Forgets the token MomCRM was given for a host. Updating there goes back to
 * doing it by hand until a new one is given.
 */
final readonly class DeleteUpdateConnection
{
    public function __construct(
        private UpdateMethodEnum $method,
    ) {}

    public function __invoke(): void
    {
        UpdateConnectionEloquentModel::query()
            ->where(Method::getDatabaseTableColumnName(), $this->method->value)
            ->first()
            ?->delete();
    }

    public static function forMethod(UpdateMethodEnum $method): void
    {
        new self($method)->handle();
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
