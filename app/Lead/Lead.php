<?php

declare(strict_types=1);

namespace App\Lead;

use App\CustomField\Properties\CustomFieldValues;
use App\Lead\Factories\LeadFactory;
use App\Lead\Properties\AnnualRevenueInCents;
use App\Lead\Properties\ConvertedAt;
use App\Lead\Properties\CreatedAt;
use App\Lead\Properties\Email;
use App\Lead\Properties\Employees;
use App\Lead\Properties\FirstName;
use App\Lead\Properties\Id;
use App\Lead\Properties\Industry;
use App\Lead\Properties\JobTitle;
use App\Lead\Properties\LastName;
use App\Lead\Properties\LostNotes;
use App\Lead\Properties\LostReasonId;
use App\Lead\Properties\MobilePhone;
use App\Lead\Properties\Organization;
use App\Lead\Properties\OwnerId;
use App\Lead\Properties\Phone;
use App\Lead\Properties\Position;
use App\Lead\Properties\SourceId;
use App\Lead\Properties\StatusId;
use App\Lead\Properties\TeamId;
use App\Lead\Properties\UpdatedAt;
use App\Lead\Properties\Website;
use Illuminate\Support\Collection;
use Mom\Data\AbstractData;
use Mom\Data\AbstractValue;

/**
 * Someone who might buy: a person, an organisation, or both, worked through
 * the team's lead statuses until they become a deal or are lost.
 *
 * @extends AbstractData<LeadEloquentModel>
 */
final class Lead extends AbstractData
{
    public function __construct(
        public AnnualRevenueInCents $annualRevenueInCents,
        public ConvertedAt $convertedAt,
        public CreatedAt $createdAt,
        public CustomFieldValues $customFields,
        public Email $email,
        public Employees $employees,
        public FirstName $firstName,
        public Id $id,
        public Industry $industry,
        public JobTitle $jobTitle,
        public LastName $lastName,
        public LostNotes $lostNotes,
        public LostReasonId $lostReasonId,
        public MobilePhone $mobilePhone,
        public Organization $organization,
        public OwnerId $ownerId,
        public Phone $phone,
        public Position $position,
        public SourceId $sourceId,
        public StatusId $statusId,
        public TeamId $teamId,
        public UpdatedAt $updatedAt,
        public Website $website,
    ) {}

    public static function getFactory(): LeadFactory
    {
        return LeadEloquentModel::factory();
    }

    public function getPrimaryKey(): AbstractValue
    {
        return $this->getId();
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function collect(Collection|array $items, string $method = 'fromData'): LeadCollection
    {
        if ($items instanceof LeadCollection) {
            return $items;
        }

        return LeadCollection::make(parent::collect($items, $method)->all());
    }

    /**
     * The person's full name, or nothing when the lead only names an organisation.
     */
    public function getFullName(): string
    {
        return trim($this->getFirstName()->toString().' '.$this->getLastName()->toString());
    }

    /**
     * What the lead is called in lists and links: the person's name, else
     * their organisation, else their email address.
     */
    public function getDisplayName(): string
    {
        foreach ([$this->getFullName(), $this->getOrganization()->toString(), $this->getEmail()->toString()] as $name) {
            if ($name !== '') {
                return $name;
            }
        }

        return __('Unnamed lead');
    }

    /**
     * The fields the lead pages show.
     *
     * @return array{id: string, name: string, first_name: ?string, last_name: ?string, full_name: string, email: ?string, mobile_phone: ?string, phone: ?string, job_title: ?string, organization: ?string, website: ?string, employees: ?string, annual_revenue_in_cents: ?int, industry: ?string, status_id: ?string, source_id: ?string, owner_id: ?string, lost_reason_id: ?string, lost_notes: ?string, position: int, converted_at: ?string, custom_fields: array<string, mixed>, created_at: ?string, updated_at: ?string}
     */
    public function toSummary(): array
    {
        return [
            'id' => $this->getId()->toString(),
            'name' => $this->getDisplayName(),
            'first_name' => $this->getFirstName()->toNullableString(),
            'last_name' => $this->getLastName()->toNullableString(),
            'full_name' => $this->getFullName(),
            'email' => $this->getEmail()->toNullableString(),
            'mobile_phone' => $this->getMobilePhone()->toNullableString(),
            'phone' => $this->getPhone()->toNullableString(),
            'job_title' => $this->getJobTitle()->toNullableString(),
            'organization' => $this->getOrganization()->toNullableString(),
            'website' => $this->getWebsite()->toNullableString(),
            'employees' => $this->getEmployees()->toNullableString(),
            'annual_revenue_in_cents' => $this->getAnnualRevenueInCents()->toNullableInteger(),
            'industry' => $this->getIndustry()->toNullableString(),
            'status_id' => $this->getStatusId()->toNullableString(),
            'source_id' => $this->getSourceId()->toNullableString(),
            'owner_id' => $this->getOwnerId()->toNullableString(),
            'lost_reason_id' => $this->getLostReasonId()->toNullableString(),
            'lost_notes' => $this->getLostNotes()->toNullableString(),
            'position' => $this->getPosition()->toInteger(),
            'converted_at' => $this->getConvertedAt()->toNullableCarbon()?->toIso8601String(),
            'custom_fields' => $this->getCustomFields()->toValues(),
            'created_at' => $this->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
            'updated_at' => $this->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }

    public function getAnnualRevenueInCents(): AnnualRevenueInCents
    {
        return $this->annualRevenueInCents;
    }

    public function setAnnualRevenueInCents(mixed $annualRevenueInCents): self
    {
        $this->annualRevenueInCents = new AnnualRevenueInCents($annualRevenueInCents instanceof AbstractValue ? $annualRevenueInCents->toValue() : $annualRevenueInCents);

        return $this;
    }

    public function getConvertedAt(): ConvertedAt
    {
        return $this->convertedAt;
    }

    public function setConvertedAt(mixed $convertedAt): self
    {
        $this->convertedAt = new ConvertedAt($convertedAt instanceof AbstractValue ? $convertedAt->toValue() : $convertedAt);

        return $this;
    }

    /**
     * Whether the lead has been converted into a deal.
     */
    public function isConverted(): bool
    {
        return $this->getConvertedAt()->isNotNull();
    }

    public function getCreatedAt(): CreatedAt
    {
        return $this->createdAt;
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

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function setEmail(mixed $email): self
    {
        $this->email = new Email($email instanceof AbstractValue ? $email->toValue() : $email);

        return $this;
    }

    public function getEmployees(): Employees
    {
        return $this->employees;
    }

    public function setEmployees(mixed $employees): self
    {
        $this->employees = new Employees($employees instanceof AbstractValue ? $employees->toValue() : $employees);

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

    public function getIndustry(): Industry
    {
        return $this->industry;
    }

    public function setIndustry(mixed $industry): self
    {
        $this->industry = new Industry($industry instanceof AbstractValue ? $industry->toValue() : $industry);

        return $this;
    }

    public function getJobTitle(): JobTitle
    {
        return $this->jobTitle;
    }

    public function setJobTitle(mixed $jobTitle): self
    {
        $this->jobTitle = new JobTitle($jobTitle instanceof AbstractValue ? $jobTitle->toValue() : $jobTitle);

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

    public function getMobilePhone(): MobilePhone
    {
        return $this->mobilePhone;
    }

    public function setMobilePhone(mixed $mobilePhone): self
    {
        $this->mobilePhone = new MobilePhone($mobilePhone instanceof AbstractValue ? $mobilePhone->toValue() : $mobilePhone);

        return $this;
    }

    public function getOrganization(): Organization
    {
        return $this->organization;
    }

    public function setOrganization(mixed $organization): self
    {
        $this->organization = new Organization($organization instanceof AbstractValue ? $organization->toValue() : $organization);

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

    public function getPhone(): Phone
    {
        return $this->phone;
    }

    public function setPhone(mixed $phone): self
    {
        $this->phone = new Phone($phone instanceof AbstractValue ? $phone->toValue() : $phone);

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

    public function getWebsite(): Website
    {
        return $this->website;
    }

    public function setWebsite(mixed $website): self
    {
        $this->website = new Website($website instanceof AbstractValue ? $website->toValue() : $website);

        return $this;
    }
}
