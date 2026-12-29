<?php

declare(strict_types=1);

namespace App\EmailSequenceSend;

use App\EmailSequenceSend\Factories\EmailSequenceSendFactory;
use App\EmailSequenceSend\Properties\ClickedAt;
use App\EmailSequenceSend\Properties\Clicks;
use App\EmailSequenceSend\Properties\CreatedAt;
use App\EmailSequenceSend\Properties\Error;
use App\EmailSequenceSend\Properties\Feedback;
use App\EmailSequenceSend\Properties\Id;
use App\EmailSequenceSend\Properties\MemberId;
use App\EmailSequenceSend\Properties\OpenedAt;
use App\EmailSequenceSend\Properties\Opens;
use App\EmailSequenceSend\Properties\SentAt;
use App\EmailSequenceSend\Properties\SequenceId;
use App\EmailSequenceSend\Properties\Status;
use App\EmailSequenceSend\Properties\StepId;
use App\EmailSequenceSend\Properties\TeamId;
use App\EmailSequenceSend\Properties\Token;
use App\EmailSequenceSend\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * One email of a sequence that went to someone, or was to: whether it went,
 * what came back about it, and whether it was opened or a link in it
 * followed.
 *
 * @extends AbstractData<EmailSequenceSendEloquentModel>
 */
final class EmailSequenceSend extends AbstractData
{
    public function __construct(
        public ClickedAt $clickedAt,
        public Clicks $clicks,
        public CreatedAt $createdAt,
        public Error $error,
        public Feedback $feedback,
        public Id $id,
        public MemberId $memberId,
        public OpenedAt $openedAt,
        public Opens $opens,
        public SentAt $sentAt,
        public SequenceId $sequenceId,
        public Status $status,
        public StepId $stepId,
        public TeamId $teamId,
        public Token $token,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailSequenceSendFactory
    {
        return EmailSequenceSendEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailSequenceSendCollection
    {
        if ($items instanceof EmailSequenceSendCollection) {
            return $items;
        }

        return EmailSequenceSendCollection::make(parent::collect($items, $method)->all());
    }

    public function getClickedAt(): ClickedAt
    {
        return $this->clickedAt;
    }

    public function setClickedAt(mixed $clickedAt): self
    {
        $this->clickedAt = new ClickedAt($clickedAt instanceof AbstractValue ? $clickedAt->toValue() : $clickedAt);

        return $this;
    }

    public function getClicks(): Clicks
    {
        return $this->clicks;
    }

    public function setClicks(mixed $clicks): self
    {
        $this->clicks = new Clicks($clicks instanceof AbstractValue ? $clicks->toValue() : $clicks);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getError(): Error
    {
        return $this->error;
    }

    public function setError(mixed $error): self
    {
        $this->error = new Error($error instanceof AbstractValue ? $error->toValue() : $error);

        return $this;
    }

    public function getFeedback(): Feedback
    {
        return $this->feedback;
    }

    public function setFeedback(mixed $feedback): self
    {
        $this->feedback = new Feedback($feedback instanceof AbstractValue ? $feedback->toValue() : $feedback);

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

    public function getMemberId(): MemberId
    {
        return $this->memberId;
    }

    public function setMemberId(mixed $memberId): self
    {
        $this->memberId = new MemberId($memberId instanceof AbstractValue ? $memberId->toValue() : $memberId);

        return $this;
    }

    public function getOpenedAt(): OpenedAt
    {
        return $this->openedAt;
    }

    public function setOpenedAt(mixed $openedAt): self
    {
        $this->openedAt = new OpenedAt($openedAt instanceof AbstractValue ? $openedAt->toValue() : $openedAt);

        return $this;
    }

    public function getOpens(): Opens
    {
        return $this->opens;
    }

    public function setOpens(mixed $opens): self
    {
        $this->opens = new Opens($opens instanceof AbstractValue ? $opens->toValue() : $opens);

        return $this;
    }

    public function getSentAt(): SentAt
    {
        return $this->sentAt;
    }

    public function setSentAt(mixed $sentAt): self
    {
        $this->sentAt = new SentAt($sentAt instanceof AbstractValue ? $sentAt->toValue() : $sentAt);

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

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function setStatus(mixed $status): self
    {
        $this->status = new Status($status instanceof AbstractValue ? $status->toValue() : $status);

        return $this;
    }

    public function getStepId(): StepId
    {
        return $this->stepId;
    }

    public function setStepId(mixed $stepId): self
    {
        $this->stepId = new StepId($stepId instanceof AbstractValue ? $stepId->toValue() : $stepId);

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

    public function getToken(): Token
    {
        return $this->token;
    }

    public function setToken(mixed $token): self
    {
        $this->token = new Token($token instanceof AbstractValue ? $token->toValue() : $token);

        return $this;
    }

    public function getUpdatedAt(): UpdatedAt
    {
        return $this->updatedAt;
    }
}
