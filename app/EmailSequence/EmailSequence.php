<?php

declare(strict_types=1);

namespace App\EmailSequence;

use App\EmailSequence\Factories\EmailSequenceFactory;
use App\EmailSequence\Properties\CheckedAt;
use App\EmailSequence\Properties\CreatedAt;
use App\EmailSequence\Properties\CreatedBy;
use App\EmailSequence\Properties\Id;
use App\EmailSequence\Properties\Name;
use App\EmailSequence\Properties\ReplyTo;
use App\EmailSequence\Properties\SegmentId;
use App\EmailSequence\Properties\StartedAt;
use App\EmailSequence\Properties\Status;
use App\EmailSequence\Properties\TeamId;
use App\EmailSequence\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * A series of marketing emails each person in a segment gets one after
 * another, a set time apart. While it is on, people who come into the segment
 * start it and people who leave the segment stop.
 *
 * @extends AbstractData<EmailSequenceEloquentModel>
 */
final class EmailSequence extends AbstractData
{
    public function __construct(
        public CheckedAt $checkedAt,
        public CreatedAt $createdAt,
        public CreatedBy $createdBy,
        public Id $id,
        public Name $name,
        public ReplyTo $replyTo,
        public SegmentId $segmentId,
        public StartedAt $startedAt,
        public Status $status,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailSequenceFactory
    {
        return EmailSequenceEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailSequenceCollection
    {
        if ($items instanceof EmailSequenceCollection) {
            return $items;
        }

        return EmailSequenceCollection::make(parent::collect($items, $method)->all());
    }

    public function getCheckedAt(): CheckedAt
    {
        return $this->checkedAt;
    }

    public function setCheckedAt(mixed $checkedAt): self
    {
        $this->checkedAt = new CheckedAt($checkedAt instanceof AbstractValue ? $checkedAt->toValue() : $checkedAt);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): CreatedBy
    {
        return $this->createdBy;
    }

    public function setCreatedBy(mixed $createdBy): self
    {
        $this->createdBy = new CreatedBy($createdBy instanceof AbstractValue ? $createdBy->toValue() : $createdBy);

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

    public function getName(): Name
    {
        return $this->name;
    }

    public function setName(mixed $name): self
    {
        $this->name = new Name($name instanceof AbstractValue ? $name->toValue() : $name);

        return $this;
    }

    public function getReplyTo(): ReplyTo
    {
        return $this->replyTo;
    }

    public function setReplyTo(mixed $replyTo): self
    {
        $this->replyTo = new ReplyTo($replyTo instanceof AbstractValue ? $replyTo->toValue() : $replyTo);

        return $this;
    }

    public function getSegmentId(): SegmentId
    {
        return $this->segmentId;
    }

    public function setSegmentId(mixed $segmentId): self
    {
        $this->segmentId = new SegmentId($segmentId instanceof AbstractValue ? $segmentId->toValue() : $segmentId);

        return $this;
    }

    public function getStartedAt(): StartedAt
    {
        return $this->startedAt;
    }

    public function setStartedAt(mixed $startedAt): self
    {
        $this->startedAt = new StartedAt($startedAt instanceof AbstractValue ? $startedAt->toValue() : $startedAt);

        return $this;
    }

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function setStatus(mixed $status): self
    {
        $this->status = new Status($status instanceof AbstractValue ? $status->toValue() : $status);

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
}
