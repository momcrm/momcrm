<?php

declare(strict_types=1);

namespace App\AiConnection;

use App\AiConnection\Factories\AiConnectionFactory;
use App\AiConnection\Properties\CanWrite;
use App\AiConnection\Properties\ClientId;
use App\AiConnection\Properties\CreatedAt;
use App\AiConnection\Properties\Id;
use App\AiConnection\Properties\LastUsedAt;
use App\AiConnection\Properties\Name;
use App\AiConnection\Properties\TeamId;
use App\AiConnection\Properties\UpdatedAt;
use App\AiConnection\Properties\UserId;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * An AI app someone connected, such as Claude. It works in one team with that
 * person's access, and never with more.
 *
 * @extends AbstractData<AiConnectionEloquentModel>
 */
final class AiConnection extends AbstractData
{
    public function __construct(
        public CanWrite $canWrite,
        public ClientId $clientId,
        public CreatedAt $createdAt,
        public Id $id,
        public LastUsedAt $lastUsedAt,
        public Name $name,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
        public UserId $userId,
    ) {}

    public static function getFactory(): AiConnectionFactory
    {
        return AiConnectionEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): AiConnectionCollection
    {
        if ($items instanceof AiConnectionCollection) {
            return $items;
        }

        return AiConnectionCollection::make(parent::collect($items, $method)->all());
    }

    public function getCanWrite(): CanWrite
    {
        return $this->canWrite;
    }

    public function setCanWrite(mixed $canWrite): self
    {
        $this->canWrite = new CanWrite($canWrite instanceof AbstractValue ? $canWrite->toValue() : $canWrite);

        return $this;
    }

    public function getClientId(): ClientId
    {
        return $this->clientId;
    }

    public function setClientId(mixed $clientId): self
    {
        $this->clientId = new ClientId($clientId instanceof AbstractValue ? $clientId->toValue() : $clientId);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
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

    public function getLastUsedAt(): LastUsedAt
    {
        return $this->lastUsedAt;
    }

    public function setLastUsedAt(mixed $lastUsedAt): self
    {
        $this->lastUsedAt = new LastUsedAt($lastUsedAt instanceof AbstractValue ? $lastUsedAt->toValue() : $lastUsedAt);

        return $this;
    }

    public function getName(): Name
    {
        return $this->name;
    }

    public function setName(mixed $name): self
    {
        $this->name = new Name($name instanceof AbstractValue ? $name->toValue() : $name);

        return $this;
    }

    public function getTeamId(): TeamId
    {
        return $this->teamId;
    }

    public function setTeamId(mixed $teamId): self
    {
        $this->teamId = new TeamId($teamId instanceof AbstractValue ? $teamId->toValue() : $teamId);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }

    public function getUserId(): UserId
    {
        return $this->userId;
    }

    public function setUserId(mixed $userId): self
    {
        $this->userId = new UserId($userId instanceof AbstractValue ? $userId->toValue() : $userId);

        return $this;
    }
}
