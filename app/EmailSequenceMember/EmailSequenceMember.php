<?php

declare(strict_types=1);

namespace App\EmailSequenceMember;

use App\EmailSequenceMember\Factories\EmailSequenceMemberFactory;
use App\EmailSequenceMember\Properties\Company;
use App\EmailSequenceMember\Properties\CreatedAt;
use App\EmailSequenceMember\Properties\Email;
use App\EmailSequenceMember\Properties\FinishedAt;
use App\EmailSequenceMember\Properties\FirstName;
use App\EmailSequenceMember\Properties\Id;
use App\EmailSequenceMember\Properties\LastName;
use App\EmailSequenceMember\Properties\NextSendAt;
use App\EmailSequenceMember\Properties\Position;
use App\EmailSequenceMember\Properties\RecordId;
use App\EmailSequenceMember\Properties\RecordType;
use App\EmailSequenceMember\Properties\SeenAt;
use App\EmailSequenceMember\Properties\SequenceId;
use App\EmailSequenceMember\Properties\Status;
use App\EmailSequenceMember\Properties\StopReason;
use App\EmailSequenceMember\Properties\TeamId;
use App\EmailSequenceMember\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * Someone going through a sequence: who they were when they joined, how far
 * they have got and when their next email is due.
 *
 * @extends AbstractData<EmailSequenceMemberEloquentModel>
 */
final class EmailSequenceMember extends AbstractData
{
    public function __construct(
        public Company $company,
        public CreatedAt $createdAt,
        public Email $email,
        public FinishedAt $finishedAt,
        public FirstName $firstName,
        public Id $id,
        public LastName $lastName,
        public NextSendAt $nextSendAt,
        public Position $position,
        public RecordId $recordId,
        public RecordType $recordType,
        public SeenAt $seenAt,
        public SequenceId $sequenceId,
        public Status $status,
        public StopReason $stopReason,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailSequenceMemberFactory
    {
        return EmailSequenceMemberEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailSequenceMemberCollection
    {
        if ($items instanceof EmailSequenceMemberCollection) {
            return $items;
        }

        return EmailSequenceMemberCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * Their name as an email is addressed to them; empty when they have none.
     */
    public function name(): string
    {
        return mb_trim("{$this->getFirstName()->toNullableString()} {$this->getLastName()->toNullableString()}");
    }

    /**
     * What an email's merge fields are filled with for them.
     *
     * @return array{email: string, first_name: ?string, last_name: ?string, company: ?string}
     */
    public function toPerson(): array
    {
        return [
            'email' => $this->getEmail()->toString(),
            'first_name' => $this->getFirstName()->toNullableString(),
            'last_name' => $this->getLastName()->toNullableString(),
            'company' => $this->getCompany()->toNullableString(),
        ];
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function setCompany(mixed $company): self
    {
        $this->company = new Company($company instanceof AbstractValue ? $company->toValue() : $company);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function setEmail(mixed $email): self
    {
        $this->email = new Email($email instanceof AbstractValue ? $email->toValue() : $email);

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

    public function getFirstName(): FirstName
    {
        return $this->firstName;
    }

    public function setFirstName(mixed $firstName): self
    {
        $this->firstName = new FirstName($firstName instanceof AbstractValue ? $firstName->toValue() : $firstName);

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

    public function getLastName(): LastName
    {
        return $this->lastName;
    }

    public function setLastName(mixed $lastName): self
    {
        $this->lastName = new LastName($lastName instanceof AbstractValue ? $lastName->toValue() : $lastName);

        return $this;
    }

    public function getNextSendAt(): NextSendAt
    {
        return $this->nextSendAt;
    }

    public function setNextSendAt(mixed $nextSendAt): self
    {
        $this->nextSendAt = new NextSendAt($nextSendAt instanceof AbstractValue ? $nextSendAt->toValue() : $nextSendAt);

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

    public function getRecordId(): RecordId
    {
        return $this->recordId;
    }

    public function setRecordId(mixed $recordId): self
    {
        $this->recordId = new RecordId($recordId instanceof AbstractValue ? $recordId->toValue() : $recordId);

        return $this;
    }

    public function getRecordType(): RecordType
    {
        return $this->recordType;
    }

    public function setRecordType(mixed $recordType): self
    {
        $this->recordType = new RecordType($recordType instanceof AbstractValue ? $recordType->toValue() : $recordType);

        return $this;
    }

    public function getSeenAt(): SeenAt
    {
        return $this->seenAt;
    }

    public function setSeenAt(mixed $seenAt): self
    {
        $this->seenAt = new SeenAt($seenAt instanceof AbstractValue ? $seenAt->toValue() : $seenAt);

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

    public function getStopReason(): StopReason
    {
        return $this->stopReason;
    }

    public function setStopReason(mixed $stopReason): self
    {
        $this->stopReason = new StopReason($stopReason instanceof AbstractValue ? $stopReason->toValue() : $stopReason);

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
