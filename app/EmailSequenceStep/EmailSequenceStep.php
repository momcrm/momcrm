<?php

declare(strict_types=1);

namespace App\EmailSequenceStep;

use App\EmailSequenceStep\Factories\EmailSequenceStepFactory;
use App\EmailSequenceStep\Properties\Body;
use App\EmailSequenceStep\Properties\Condition;
use App\EmailSequenceStep\Properties\ConditionScore;
use App\EmailSequenceStep\Properties\ConditionStepId;
use App\EmailSequenceStep\Properties\CreatedAt;
use App\EmailSequenceStep\Properties\DelayMinutes;
use App\EmailSequenceStep\Properties\Id;
use App\EmailSequenceStep\Properties\Position;
use App\EmailSequenceStep\Properties\SequenceId;
use App\EmailSequenceStep\Properties\Subject;
use App\EmailSequenceStep\Properties\TeamId;
use App\EmailSequenceStep\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * One email of a sequence, how long it waits after the one before it, and
 * who of the people reaching it are sent it.
 *
 * @extends AbstractData<EmailSequenceStepEloquentModel>
 */
final class EmailSequenceStep extends AbstractData
{
    public function __construct(
        public Body $body,
        public Condition $condition,
        public ConditionScore $conditionScore,
        public ConditionStepId $conditionStepId,
        public CreatedAt $createdAt,
        public DelayMinutes $delayMinutes,
        public Id $id,
        public Position $position,
        public SequenceId $sequenceId,
        public Subject $subject,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailSequenceStepFactory
    {
        return EmailSequenceStepEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailSequenceStepCollection
    {
        if ($items instanceof EmailSequenceStepCollection) {
            return $items;
        }

        return EmailSequenceStepCollection::make(parent::collect($items, $method)->all());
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

    public function getCondition(): Condition
    {
        return $this->condition;
    }

    public function setCondition(mixed $condition): self
    {
        $this->condition = new Condition($condition instanceof AbstractValue ? $condition->toValue() : $condition);

        return $this;
    }

    public function getConditionScore(): ConditionScore
    {
        return $this->conditionScore;
    }

    public function setConditionScore(mixed $conditionScore): self
    {
        $this->conditionScore = new ConditionScore($conditionScore instanceof AbstractValue ? $conditionScore->toValue() : $conditionScore);

        return $this;
    }

    public function getConditionStepId(): ConditionStepId
    {
        return $this->conditionStepId;
    }

    public function setConditionStepId(mixed $conditionStepId): self
    {
        $this->conditionStepId = new ConditionStepId($conditionStepId instanceof AbstractValue ? $conditionStepId->toValue() : $conditionStepId);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getDelayMinutes(): DelayMinutes
    {
        return $this->delayMinutes;
    }

    public function setDelayMinutes(mixed $delayMinutes): self
    {
        $this->delayMinutes = new DelayMinutes($delayMinutes instanceof AbstractValue ? $delayMinutes->toValue() : $delayMinutes);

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

    public function getPosition(): Position
    {
        return $this->position;
    }

    public function setPosition(mixed $position): self
    {
        $this->position = new Position($position instanceof AbstractValue ? $position->toValue() : $position);

        return $this;
    }

    public function getSequenceId(): SequenceId
    {
        return $this->sequenceId;
    }

    public function setSequenceId(mixed $sequenceId): self
    {
        $this->sequenceId = new SequenceId($sequenceId instanceof AbstractValue ? $sequenceId->toValue() : $sequenceId);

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
