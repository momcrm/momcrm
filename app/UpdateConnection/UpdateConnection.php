<?php

declare(strict_types=1);

namespace App\UpdateConnection;

use App\Release\UpdateMethodEnum;
use App\Shared\Types;
use App\UpdateConnection\Factories\UpdateConnectionFactory;
use App\UpdateConnection\Properties\ConnectedById;
use App\UpdateConnection\Properties\CreatedAt;
use App\UpdateConnection\Properties\Id;
use App\UpdateConnection\Properties\Method;
use App\UpdateConnection\Properties\Settings;
use App\UpdateConnection\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * What lets MomCRM update itself on the host it runs on, such as a Railway
 * project token. The token is deliberately not on this object, so it can be
 * sent to pages without giving it away: read it with token().
 *
 * @extends AbstractData<UpdateConnectionEloquentModel>
 */
final class UpdateConnection extends AbstractData
{
    public function __construct(
        public ConnectedById $connectedById,
        public CreatedAt $createdAt,
        public Id $id,
        public Method $method,
        public Settings $settings,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): UpdateConnectionFactory
    {
        return UpdateConnectionEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): UpdateConnectionCollection
    {
        if ($items instanceof UpdateConnectionCollection) {
            return $items;
        }

        return UpdateConnectionCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * Read from the encrypted column each time it is asked for, and never
     * kept on this object.
     */
    public function token(): string
    {
        $token = UpdateConnectionEloquentModel::query()->find($this->getId()->toString())?->credentials[UpdateConnectionEloquentModel::TOKEN] ?? null;

        return is_string($token) ? $token : '';
    }

    public function setting(string $key): string
    {
        $value = $this->getSettings()->toArray()[$key] ?? null;

        return is_string($value) ? $value : '';
    }

    /**
     * What the Environment page shows about the connection. Never the token.
     *
     * @return array{method: string, settings: array<string, mixed>, connected_at: ?string}
     */
    public function present(): array
    {
        return [
            'method' => $this->getMethod()->toEnum()->value,
            'settings' => Types::stringKeyed($this->getSettings()->toArray()),
            'connected_at' => $this->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }

    public function isFor(UpdateMethodEnum $method): bool
    {
        return $this->getMethod()->toEnum() === $method;
    }

    public function getConnectedById(): ConnectedById
    {
        return $this->connectedById;
    }

    public function setConnectedById(mixed $connectedById): self
    {
        $this->connectedById = new ConnectedById($connectedById instanceof AbstractValue ? $connectedById->toValue() : $connectedById);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getMethod(): Method
    {
        return $this->method;
    }

    public function setMethod(mixed $method): self
    {
        $this->method = new Method($method instanceof AbstractValue ? $method->toValue() : $method);

        return $this;
    }

    public function getId(): Id
    {
        return $this->id;
    }

    public function setId(mixed $id): self
    {
        $this->id = new Id($id instanceof AbstractValue ? $id->toValue() : $id);

        return $this;
    }

    public function getSettings(): Settings
    {
        return $this->settings;
    }

    public function setSettings(mixed $settings): self
    {
        $this->settings = new Settings($settings instanceof AbstractValue ? $settings->toValue() : $settings);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }
}
