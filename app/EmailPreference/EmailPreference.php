<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\EmailPreference\Factories\EmailPreferenceFactory;
use App\EmailPreference\Properties\ChangedBy;
use App\EmailPreference\Properties\CreatedAt;
use App\EmailPreference\Properties\Email;
use App\EmailPreference\Properties\Id;
use App\EmailPreference\Properties\Source;
use App\EmailPreference\Properties\Status;
use App\EmailPreference\Properties\StatusChangedAt;
use App\EmailPreference\Properties\TeamId;
use App\EmailPreference\Properties\Token;
use App\EmailPreference\Properties\UpdatedAt;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * Whether the person behind an email address wants a team's marketing
 * emails: subscribed, unsubscribed, or nothing said either way. It belongs
 * to the address, not to a lead or a contact, so every record with that
 * address shares it and an unsubscribe outlives them.
 *
 * @extends AbstractData<EmailPreferenceEloquentModel>
 */
final class EmailPreference extends AbstractData
{
    public function __construct(
        public ChangedBy $changedBy,
        public CreatedAt $createdAt,
        public Email $email,
        public Id $id,
        public Source $source,
        public Status $status,
        public StatusChangedAt $statusChangedAt,
        public TeamId $teamId,
        public Token $token,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): EmailPreferenceFactory
    {
        return EmailPreferenceEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): EmailPreferenceCollection
    {
        if ($items instanceof EmailPreferenceCollection) {
            return $items;
        }

        return EmailPreferenceCollection::make(parent::collect($items, $method)->all());
    }

    public function isUnsubscribed(): bool
    {
        return $this->getStatus()->toNullableEnum() === EmailPreferenceStatusEnum::Unsubscribed;
    }

    /**
     * Whether the person unsubscribed themselves, or said as much by
     * reporting an email as spam. Only they can subscribe
     * again then: nobody in the team may undo it for them.
     */
    public function isUnsubscribedByPerson(): bool
    {
        return $this->isUnsubscribed() && in_array($this->getSource()->toNullableEnum(), [EmailPreferenceSourceEnum::Person, EmailPreferenceSourceEnum::Complaint], true);
    }

    /**
     * Sets the status as of now, by the person themselves or by the team
     * member given.
     */
    public function markAs(EmailPreferenceStatusEnum $status, EmailPreferenceSourceEnum $source, ?string $changedBy = null): self
    {
        return $this
            ->setStatus($status)
            ->setSource($source)
            ->setChangedBy($source === EmailPreferenceSourceEnum::Staff ? $changedBy : null)
            ->setStatusChangedAt(CarbonImmutable::now());
    }

    /**
     * What a lead's or a contact's page shows about their marketing emails.
     * `locked` means the person unsubscribed themselves or reported spam, so the team can't
     * subscribe them again.
     *
     * @return array{status: ?string, source: ?string, changed_at: ?string, locked: bool}
     */
    public function toSummary(): array
    {
        return [
            'status' => $this->getStatus()->toNullableEnum()?->value,
            'source' => $this->getSource()->toNullableEnum()?->value,
            'changed_at' => $this->getStatusChangedAt()->toNullableCarbon()?->toIso8601String(),
            'locked' => $this->isUnsubscribedByPerson(),
        ];
    }

    public function getChangedBy(): ChangedBy
    {
        return $this->changedBy;
    }

    public function setChangedBy(mixed $changedBy): self
    {
        $this->changedBy = new ChangedBy($changedBy instanceof AbstractValue ? $changedBy->toValue() : $changedBy);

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

    /**
     * The address is kept in lower case with no space around it.
     */
    public function setEmail(mixed $email): self
    {
        $email = $email instanceof AbstractValue ? $email->toValue() : $email;
        $this->email = new Email(Email::normalise(is_string($email) ? $email : null));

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

    public function getSource(): Source
    {
        return $this->source;
    }

    public function setSource(mixed $source): self
    {
        $this->source = new Source($source instanceof AbstractValue ? $source->toValue() : $source);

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

    public function getStatusChangedAt(): StatusChangedAt
    {
        return $this->statusChangedAt;
    }

    public function setStatusChangedAt(mixed $statusChangedAt): self
    {
        $this->statusChangedAt = new StatusChangedAt($statusChangedAt instanceof AbstractValue ? $statusChangedAt->toValue() : $statusChangedAt);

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
