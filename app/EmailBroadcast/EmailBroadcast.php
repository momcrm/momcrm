<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\EmailBroadcast\Factories\EmailBroadcastFactory;
use App\EmailBroadcast\Properties\Body;
use App\EmailBroadcast\Properties\CreatedAt;
use App\EmailBroadcast\Properties\CreatedBy;
use App\EmailBroadcast\Properties\FinishedAt;
use App\EmailBroadcast\Properties\Id;
use App\EmailBroadcast\Properties\ReplyTo;
use App\EmailBroadcast\Properties\ScheduledAt;
use App\EmailBroadcast\Properties\SegmentId;
use App\EmailBroadcast\Properties\SegmentName;
use App\EmailBroadcast\Properties\StartedAt;
use App\EmailBroadcast\Properties\Status;
use App\EmailBroadcast\Properties\Subject;
use App\EmailBroadcast\Properties\TeamId;
use App\EmailBroadcast\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * A marketing email a team sends once to everyone in a segment who can be
 * sent marketing emails. It is written as a draft, then sent at once or at a
 * set time; its recipients are picked when sending begins.
 *
 * @extends AbstractData<EmailBroadcastEloquentModel>
 */
final class EmailBroadcast extends AbstractData
{
    public function __construct(
        public Body $body,
        public CreatedAt $createdAt,
        public CreatedBy $createdBy,
        public FinishedAt $finishedAt,
        public Id $id,
        public ReplyTo $replyTo,
        public ScheduledAt $scheduledAt,
        public SegmentId $segmentId,
        public SegmentName $segmentName,
        public StartedAt $startedAt,
        public Status $status,
        public Subject $subject,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailBroadcastFactory
    {
        return EmailBroadcastEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailBroadcastCollection
    {
        if ($items instanceof EmailBroadcastCollection) {
            return $items;
        }

        return EmailBroadcastCollection::make(parent::collect($items, $method)->all());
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

    public function getCreatedBy(): CreatedBy
    {
        return $this->createdBy;
    }

    public function setCreatedBy(mixed $createdBy): self
    {
        $this->createdBy = new CreatedBy($createdBy instanceof AbstractValue ? $createdBy->toValue() : $createdBy);

        return $this;
    }

    public function getFinishedAt(): FinishedAt
    {
        return $this->finishedAt;
    }

    public function setFinishedAt(mixed $finishedAt): self
    {
        $this->finishedAt = new FinishedAt($finishedAt instanceof AbstractValue ? $finishedAt->toValue() : $finishedAt);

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

    public function getReplyTo(): ReplyTo
    {
        return $this->replyTo;
    }

    public function setReplyTo(mixed $replyTo): self
    {
        $this->replyTo = new ReplyTo($replyTo instanceof AbstractValue ? $replyTo->toValue() : $replyTo);

        return $this;
    }

    public function getScheduledAt(): ScheduledAt
    {
        return $this->scheduledAt;
    }

    public function setScheduledAt(mixed $scheduledAt): self
    {
        $this->scheduledAt = new ScheduledAt($scheduledAt instanceof AbstractValue ? $scheduledAt->toValue() : $scheduledAt);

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

    public function getSegmentName(): SegmentName
    {
        return $this->segmentName;
    }

    public function setSegmentName(mixed $segmentName): self
    {
        $this->segmentName = new SegmentName($segmentName instanceof AbstractValue ? $segmentName->toValue() : $segmentName);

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

    public function getSubject(): Subject
    {
        return $this->subject;
    }

    public function setSubject(mixed $subject): self
    {
        $this->subject = new Subject($subject instanceof AbstractValue ? $subject->toValue() : $subject);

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
