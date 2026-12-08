<?php

declare(strict_types=1);

namespace App\LeadForm;

use App\LeadForm\Factories\LeadFormFactory;
use App\LeadForm\Properties\CreatedAt;
use App\LeadForm\Properties\Fields;
use App\LeadForm\Properties\Id;
use App\LeadForm\Properties\IsEnabled;
use App\LeadForm\Properties\OwnerId;
use App\LeadForm\Properties\TeamId;
use App\LeadForm\Properties\ThankYouMessage;
use App\LeadForm\Properties\Token;
use App\LeadForm\Properties\UpdatedAt;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * A team's public web form, which anyone with its address can fill in to
 * become one of the team's leads.
 *
 * @extends AbstractData<LeadFormEloquentModel>
 */
final class LeadForm extends AbstractData
{
    public function __construct(
        public CreatedAt $createdAt,
        public Fields $fields,
        public Id $id,
        public IsEnabled $isEnabled,
        public OwnerId $ownerId,
        public TeamId $teamId,
        public ThankYouMessage $thankYouMessage,
        public Token $token,
        public UpdatedAt $updatedAt,
    ) {}

    public static function getFactory(): LeadFormFactory
    {
        return LeadFormEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): LeadFormCollection
    {
        if ($items instanceof LeadFormCollection) {
            return $items;
        }

        return LeadFormCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * Whether it takes leads: saved and turned on.
     */
    public function isTakingLeads(): bool
    {
        return $this->isNotNull() && $this->getIsEnabled()->toBoolean();
    }

    /**
     * What whoever sent the form reads afterwards.
     */
    public function thankYou(): string
    {
        return $this->getThankYouMessage()->toNullableString() ?? __('Thank you. We will be in touch soon.');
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

    public function getFields(): Fields
    {
        return $this->fields;
    }

    public function setFields(mixed $fields): self
    {
        $this->fields = new Fields($fields instanceof AbstractValue ? $fields->toValue() : $fields);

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

    public function getIsEnabled(): IsEnabled
    {
        return $this->isEnabled;
    }

    public function setIsEnabled(mixed $isEnabled): self
    {
        $this->isEnabled = new IsEnabled($isEnabled instanceof AbstractValue ? $isEnabled->toValue() : $isEnabled);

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

    public function getTeamId(): TeamId
    {
        return $this->teamId;
    }

    public function setTeamId(mixed $teamId): self
    {
        $this->teamId = new TeamId($teamId instanceof AbstractValue ? $teamId->toValue() : $teamId);

        return $this;
    }

    public function getThankYouMessage(): ThankYouMessage
    {
        return $this->thankYouMessage;
    }

    public function setThankYouMessage(mixed $thankYouMessage): self
    {
        $this->thankYouMessage = new ThankYouMessage($thankYouMessage instanceof AbstractValue ? $thankYouMessage->toValue() : $thankYouMessage);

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

    public function setUpdatedAt(mixed $updatedAt): self
    {
        $this->updatedAt = new UpdatedAt($updatedAt instanceof AbstractValue ? $updatedAt->toValue() : $updatedAt);

        return $this;
    }
}
