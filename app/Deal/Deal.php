<?php

declare(strict_types=1);

namespace App\Deal;

use App\CustomField\Properties\CustomFieldValues;
use App\Deal\Factories\DealFactory;
use App\Deal\Properties\AmountInCents;
use App\Deal\Properties\ClosedOn;
use App\Deal\Properties\ContactId;
use App\Deal\Properties\CreatedAt;
use App\Deal\Properties\Currency;
use App\Deal\Properties\CustomerId;
use App\Deal\Properties\ExpectedCloseOn;
use App\Deal\Properties\Id;
use App\Deal\Properties\LeadId;
use App\Deal\Properties\LostNotes;
use App\Deal\Properties\LostReasonId;
use App\Deal\Properties\Name;
use App\Deal\Properties\OwnerId;
use App\Deal\Properties\Position;
use App\Deal\Properties\Probability;
use App\Deal\Properties\SourceId;
use App\Deal\Properties\StatusId;
use App\Deal\Properties\TeamId;
use App\Deal\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * A sale being worked: what it is worth, who it is with, and where it is
 * in the team's deal statuses until it is won or lost.
 *
 * @extends AbstractData<DealEloquentModel>
 */
final class Deal extends AbstractData
{
    public function __construct(
        public AmountInCents $amountInCents,
        public ClosedOn $closedOn,
        public ContactId $contactId,
        public CreatedAt $createdAt,
        public Currency $currency,
        public CustomFieldValues $customFields,
        public CustomerId $customerId,
        public ExpectedCloseOn $expectedCloseOn,
        public Id $id,
        public LeadId $leadId,
        public LostNotes $lostNotes,
        public LostReasonId $lostReasonId,
        public Name $name,
        public OwnerId $ownerId,
        public Position $position,
        public Probability $probability,
        public SourceId $sourceId,
        public StatusId $statusId,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): DealFactory
    {
        return DealEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): DealCollection
    {
        if ($items instanceof DealCollection) {
            return $items;
        }

        return DealCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * What the deal is called in lists and links.
     */
    public function getDisplayName(): string
    {
        return $this->getName()->toString() !== '' ? $this->getName()->toString() : __('Unnamed deal');
    }

    /**
     * The amount weighed by how likely the deal is to be won, in cents, or
     * nothing when either is unknown.
     */
    public function getWeightedAmountInCents(): ?int
    {
        $amount = $this->getAmountInCents()->toNullableInteger();
        $probability = $this->getProbability()->toNullableInteger();

        return $amount === null || $probability === null ? null : intdiv($amount * $probability, 100);
    }

    /**
     * The fields the deal pages show.
     *
     * @return array{id: string, name: string, customer_id: ?string, contact_id: ?string, lead_id: ?string, status_id: ?string, source_id: ?string, owner_id: ?string, lost_reason_id: ?string, lost_notes: ?string, amount_in_cents: ?int, currency: string, probability: ?int, weighted_amount_in_cents: ?int, expected_close_on: ?string, closed_on: ?string, position: int, custom_fields: array<string, mixed>, created_at: ?string, updated_at: ?string}
     */
    public function toSummary(): array
    {
        return [
            'id' => $this->getId()->toString(),
            'name' => $this->getDisplayName(),
            'customer_id' => $this->getCustomerId()->toNullableString(),
            'contact_id' => $this->getContactId()->toNullableString(),
            'lead_id' => $this->getLeadId()->toNullableString(),
            'status_id' => $this->getStatusId()->toNullableString(),
            'source_id' => $this->getSourceId()->toNullableString(),
            'owner_id' => $this->getOwnerId()->toNullableString(),
            'lost_reason_id' => $this->getLostReasonId()->toNullableString(),
            'lost_notes' => $this->getLostNotes()->toNullableString(),
            'amount_in_cents' => $this->getAmountInCents()->toNullableInteger(),
            'currency' => $this->getCurrency()->toEnum()->value,
            'probability' => $this->getProbability()->toNullableInteger(),
            'weighted_amount_in_cents' => $this->getWeightedAmountInCents(),
            'expected_close_on' => $this->getExpectedCloseOn()->toNullableCarbon()?->toDateString(),
            'closed_on' => $this->getClosedOn()->toNullableCarbon()?->toDateString(),
            'position' => $this->getPosition()->toInteger(),
            'custom_fields' => $this->getCustomFields()->toValues(),
            'created_at' => $this->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
            'updated_at' => $this->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }

    public function getAmountInCents(): AmountInCents
    {
        return $this->amountInCents;
    }

    public function setAmountInCents(mixed $amountInCents): self
    {
        $this->amountInCents = new AmountInCents($amountInCents instanceof AbstractValue ? $amountInCents->toValue() : $amountInCents);

        return $this;
    }

    public function getClosedOn(): ClosedOn
    {
        return $this->closedOn;
    }

    public function setClosedOn(mixed $closedOn): self
    {
        $this->closedOn = new ClosedOn($closedOn instanceof AbstractValue ? $closedOn->toValue() : $closedOn);

        return $this;
    }

    public function getContactId(): ContactId
    {
        return $this->contactId;
    }

    public function setContactId(mixed $contactId): self
    {
        $this->contactId = new ContactId($contactId instanceof AbstractValue ? $contactId->toValue() : $contactId);

        return $this;
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function setCurrency(mixed $currency): self
    {
        $this->currency = new Currency($currency instanceof AbstractValue ? $currency->toValue() : $currency);

        return $this;
    }

    public function getCustomFields(): CustomFieldValues
    {
        return $this->customFields;
    }

    public function setCustomFields(mixed $customFields): self
    {
        $this->customFields = new CustomFieldValues($customFields instanceof AbstractValue ? $customFields->toValue() : $customFields);

        return $this;
    }

    public function getCustomerId(): CustomerId
    {
        return $this->customerId;
    }

    public function setCustomerId(mixed $customerId): self
    {
        $this->customerId = new CustomerId($customerId instanceof AbstractValue ? $customerId->toValue() : $customerId);

        return $this;
    }

    public function getExpectedCloseOn(): ExpectedCloseOn
    {
        return $this->expectedCloseOn;
    }

    public function setExpectedCloseOn(mixed $expectedCloseOn): self
    {
        $this->expectedCloseOn = new ExpectedCloseOn($expectedCloseOn instanceof AbstractValue ? $expectedCloseOn->toValue() : $expectedCloseOn);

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

    public function getLeadId(): LeadId
    {
        return $this->leadId;
    }

    public function setLeadId(mixed $leadId): self
    {
        $this->leadId = new LeadId($leadId instanceof AbstractValue ? $leadId->toValue() : $leadId);

        return $this;
    }

    public function getLostNotes(): LostNotes
    {
        return $this->lostNotes;
    }

    public function setLostNotes(mixed $lostNotes): self
    {
        $this->lostNotes = new LostNotes($lostNotes instanceof AbstractValue ? $lostNotes->toValue() : $lostNotes);

        return $this;
    }

    public function getLostReasonId(): LostReasonId
    {
        return $this->lostReasonId;
    }

    public function setLostReasonId(mixed $lostReasonId): self
    {
        $this->lostReasonId = new LostReasonId($lostReasonId instanceof AbstractValue ? $lostReasonId->toValue() : $lostReasonId);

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

    public function getOwnerId(): OwnerId
    {
        return $this->ownerId;
    }

    public function setOwnerId(mixed $ownerId): self
    {
        $this->ownerId = new OwnerId($ownerId instanceof AbstractValue ? $ownerId->toValue() : $ownerId);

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

    public function getProbability(): Probability
    {
        return $this->probability;
    }

    public function setProbability(mixed $probability): self
    {
        $this->probability = new Probability($probability instanceof AbstractValue ? $probability->toValue() : $probability);

        return $this;
    }

    public function getSourceId(): SourceId
    {
        return $this->sourceId;
    }

    public function setSourceId(mixed $sourceId): self
    {
        $this->sourceId = new SourceId($sourceId instanceof AbstractValue ? $sourceId->toValue() : $sourceId);

        return $this;
    }

    public function getStatusId(): StatusId
    {
        return $this->statusId;
    }

    public function setStatusId(mixed $statusId): self
    {
        $this->statusId = new StatusId($statusId instanceof AbstractValue ? $statusId->toValue() : $statusId);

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
