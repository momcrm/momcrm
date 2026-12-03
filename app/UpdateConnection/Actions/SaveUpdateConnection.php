<?php

declare(strict_types=1);

namespace App\UpdateConnection\Actions;

use App\Release\UpdateMethodEnum;
use App\UpdateConnection\Properties\ConnectedById;
use App\UpdateConnection\Properties\Id;
use App\UpdateConnection\Properties\Method;
use App\UpdateConnection\Properties\Settings;
use App\UpdateConnection\UpdateConnection;
use App\UpdateConnection\UpdateConnectionEloquentModel;

/**
 * Keeps the token MomCRM updates itself with on a host, encrypted on the way
 * in. A new token for the same host replaces the old one.
 */
final readonly class SaveUpdateConnection
{
    /**
     * @param  array<string, string>  $settings
     */
    public function __construct(
        private UpdateMethodEnum $method,
        private string $token,
        private array $settings,
        private ?string $connectedById,
    ) {}

    public function __invoke(): UpdateConnection
    {
        $model = UpdateConnectionEloquentModel::query()
            ->where(Method::getDatabaseTableColumnName(), $this->method->value)
            ->first();

        $model ??= new UpdateConnectionEloquentModel([
            Id::getDatabaseTableColumnName() => Id::generate()->toString(),
            Method::getDatabaseTableColumnName() => $this->method->value,
        ]);

        $model->fill([
            Settings::getDatabaseTableColumnName() => $this->settings,
            ConnectedById::getDatabaseTableColumnName() => $this->connectedById,
        ]);
        $model->credentials = [UpdateConnectionEloquentModel::TOKEN => $this->token];
        $model->save();

        return UpdateConnection::fromEloquentModel($model->refresh());
    }

    /**
     * @param  array<string, string>  $settings
     */
    public static function forMethod(UpdateMethodEnum $method, string $token, array $settings, ?string $connectedById): UpdateConnection
    {
        return new self($method, $token, $settings, $connectedById)->handle();
    }

    public function handle(): UpdateConnection
    {
        return $this->__invoke();
    }

    public function execute(): UpdateConnection
    {
        return $this->__invoke();
    }
}
