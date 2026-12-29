<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient;

use App\EmailBroadcastRecipient\Factories\EmailBroadcastRecipientFactory;
use App\EmailBroadcastRecipient\Properties\BroadcastId;
use App\EmailBroadcastRecipient\Properties\ClickedAt;
use App\EmailBroadcastRecipient\Properties\Clicks;
use App\EmailBroadcastRecipient\Properties\Company;
use App\EmailBroadcastRecipient\Properties\CreatedAt;
use App\EmailBroadcastRecipient\Properties\Email;
use App\EmailBroadcastRecipient\Properties\Error;
use App\EmailBroadcastRecipient\Properties\Feedback;
use App\EmailBroadcastRecipient\Properties\FirstName;
use App\EmailBroadcastRecipient\Properties\Id;
use App\EmailBroadcastRecipient\Properties\LastName;
use App\EmailBroadcastRecipient\Properties\OpenedAt;
use App\EmailBroadcastRecipient\Properties\Opens;
use App\EmailBroadcastRecipient\Properties\RecordId;
use App\EmailBroadcastRecipient\Properties\RecordType;
use App\EmailBroadcastRecipient\Properties\SentAt;
use App\EmailBroadcastRecipient\Properties\Status;
use App\EmailBroadcastRecipient\Properties\TeamId;
use App\EmailBroadcastRecipient\Properties\Token;
use App\EmailBroadcastRecipient\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * One address a broadcast goes to, with who it belonged to when sending
 * began, whether the email went, and whether it was opened or a link in it
 * followed.
 *
 * @extends AbstractData<EmailBroadcastRecipientEloquentModel>
 */
final class EmailBroadcastRecipient extends AbstractData
{
    public function __construct(
        public BroadcastId $broadcastId,
        public ClickedAt $clickedAt,
        public Clicks $clicks,
        public Company $company,
        public CreatedAt $createdAt,
        public Email $email,
        public Error $error,
        public Feedback $feedback,
        public FirstName $firstName,
        public Id $id,
        public LastName $lastName,
        public OpenedAt $openedAt,
        public Opens $opens,
        public RecordId $recordId,
        public RecordType $recordType,
        public SentAt $sentAt,
        public Status $status,
        public TeamId $teamId,
        public Token $token,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailBroadcastRecipientFactory
    {
        return EmailBroadcastRecipientEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailBroadcastRecipientCollection
    {
        if ($items instanceof EmailBroadcastRecipientCollection) {
            return $items;
        }

        return EmailBroadcastRecipientCollection::make(parent::collect($items, $method)->all());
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

    public function getBroadcastId(): BroadcastId
    {
        return $this->broadcastId;
    }

    public function setBroadcastId(mixed $broadcastId): self
    {
        $this->broadcastId = new BroadcastId($broadcastId instanceof AbstractValue ? $broadcastId->toValue() : $broadcastId);

        return $this;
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

    public function getSentAt(): SentAt
    {
        return $this->sentAt;
    }

    public function setSentAt(mixed $sentAt): self
    {
        $this->sentAt = new SentAt($sentAt instanceof AbstractValue ? $sentAt->toValue() : $sentAt);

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
