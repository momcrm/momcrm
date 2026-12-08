<?php

declare(strict_types=1);

namespace App\Note;

use App\Note\Factories\NoteFactory;
use App\Note\Properties\Body;
use App\Note\Properties\CreatedAt;
use App\Note\Properties\Id;
use App\Note\Properties\SubjectId;
use App\Note\Properties\SubjectType;
use App\Note\Properties\TeamId;
use App\Note\Properties\Title;
use App\Note\Properties\UpdatedAt;
use App\Note\Properties\UserId;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * A note written about a lead or a deal, such as what was said on a call.
 *
 * @extends AbstractData<NoteEloquentModel>
 */
final class Note extends AbstractData
{
    public function __construct(
        public Body $body,
        public CreatedAt $createdAt,
        public Id $id,
        public SubjectId $subjectId,
        public SubjectType $subjectType,
        public TeamId $teamId,
        public Title $title,
        public UpdatedAt $updatedAt,
        public UserId $userId,
    ) {}

    public static function getFactory(): NoteFactory
    {
        return NoteEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): NoteCollection
    {
        if ($items instanceof NoteCollection) {
            return $items;
        }

        return NoteCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * The note as the lead and deal pages list it.
     *
     * @return array{id: string, title: ?string, body: string, user_id: ?string, created_at: ?string, updated_at: ?string}
     */
    public function toListItem(): array
    {
        return [
            'id' => $this->getId()->toString(),
            'title' => $this->getTitle()->toNullableString(),
            'body' => $this->getBody()->toString(),
            'user_id' => $this->getUserId()->toNullableString(),
            'created_at' => $this->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
            'updated_at' => $this->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }

    public function getBody(): Body
    {
        return $this->body;
    }

    public function setBody(mixed $body): self
    {
        $this->body = new Body($body instanceof AbstractValue ? $body->toValue() : $body);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function setCreatedAt(mixed $createdAt): self
    {
        $this->createdAt = new CreatedAt($createdAt instanceof AbstractValue ? $createdAt->toValue() : $createdAt);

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

    public function getSubjectId(): SubjectId
    {
        return $this->subjectId;
    }

    public function setSubjectId(mixed $subjectId): self
    {
        $this->subjectId = new SubjectId($subjectId instanceof AbstractValue ? $subjectId->toValue() : $subjectId);

        return $this;
    }

    public function getSubjectType(): SubjectType
    {
        return $this->subjectType;
    }

    public function setSubjectType(mixed $subjectType): self
    {
        $this->subjectType = new SubjectType($subjectType instanceof AbstractValue ? $subjectType->toValue() : $subjectType);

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

    public function getTitle(): Title
    {
        return $this->title;
    }

    public function setTitle(mixed $title): self
    {
        $this->title = new Title($title instanceof AbstractValue ? $title->toValue() : $title);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(mixed $updatedAt): self
    {
        $this->updatedAt = new UpdatedAt($updatedAt instanceof AbstractValue ? $updatedAt->toValue() : $updatedAt);

        return $this;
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
