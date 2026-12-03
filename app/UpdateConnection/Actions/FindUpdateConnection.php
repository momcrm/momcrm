<?php

declare(strict_types=1);

namespace App\UpdateConnection\Actions;

use App\Release\UpdateMethodEnum;
use App\UpdateConnection\Properties\Method;
use App\UpdateConnection\UpdateConnection;
use App\UpdateConnection\UpdateConnectionEloquentModel;

/**
 * The token MomCRM was given for a host, if it has one.
 */
final readonly class FindUpdateConnection
{
    public function __construct(
        private UpdateMethodEnum $method,
    ) {}

    public function __invoke(): ?UpdateConnection
    {
        $model = UpdateConnectionEloquentModel::query()
            ->where(Method::getDatabaseTableColumnName(), $this->method->value)
            ->first();

        return $model === null ? null : UpdateConnection::fromEloquentModel($model);
    }

    public static function forMethod(UpdateMethodEnum $method): ?UpdateConnection
    {
        return new self($method)->handle();
    }

    public function handle(): ?UpdateConnection
    {
        return $this->__invoke();
    }

    public function execute(): ?UpdateConnection
    {
        return $this->__invoke();
    }
}
