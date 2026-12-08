<?php

declare(strict_types=1);

namespace App\Lead\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\Choice;
use App\Choice\ChoiceListEnum;
use App\Contact\Actions\CreateContact;
use App\Contact\Contact;
use App\Customer\Actions\CreateCustomer;
use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\Customer\CustomerStatusEnum;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomField;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\CustomField\Properties\CustomFieldValues;
use App\Deal\Actions\CreateDeal;
use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use App\Lead\LeadConversion;
use App\Lead\LeadConversionChoiceEnum;
use App\Lead\LeadEloquentModel;
use App\Lead\LeadStatusCategoryEnum;
use App\Lead\Properties\TeamId;
use App\Team\Scopes\CurrentTeamScope;
use Illuminate\Support\Facades\DB;

/**
 * Turns a lead into a deal, in one go: makes or picks its company and
 * contact, adds the deal with the lead's owner, source and the custom
 * fields both share, and marks the lead converted in its first won status.
 * The lead's comments, files and activity stay on it, and the deal points
 * back at it. A lead already converted gives back the deal it became.
 */
final readonly class ConvertLead
{
    public function __construct(
        private Lead $lead,
        private LeadConversion $conversion,
        private ?string $convertedById = null,
    ) {}

    /**
     * @throws CouldNotFindLead
     */
    public function __invoke(): Deal
    {
        return DB::transaction(function (): Deal {
            $teamId = $this->lead->getTeamId()->toString();
            $model = LeadEloquentModel::query()
                ->withoutGlobalScope(CurrentTeamScope::class)
                ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                ->lockForUpdate()
                ->find($this->lead->getId()->toString());

            if ($model === null) {
                throw CouldNotFindLead::notFound();
            }

            $lead = Lead::fromEloquentModel($model);
            $existing = $lead->isConverted() ? FindDeal::forLead($lead->getId()->toString(), $teamId) : Deal::new();

            if ($existing->isNotNull()) {
                return $existing;
            }

            $customer = $this->customer($lead, $teamId);
            $contactId = match ($this->conversion->contact) {
                LeadConversionChoiceEnum::New => $this->createContact($lead, $teamId, $customer)->getId()->toString(),
                LeadConversionChoiceEnum::Existing => $this->conversion->contactId,
                LeadConversionChoiceEnum::None => null,
            };

            $deal = CreateDeal::fromDeal(
                $this->conversion->deal
                    ->setName($this->conversion->deal->getName()->toNullableString() ?? $customer?->getName()->toNullableString() ?? $lead->getDisplayName())
                    ->setCustomerId($customer?->getId()->toString())
                    ->setContactId($contactId)
                    ->setLeadId($lead->getId()->toString())
                    ->setOwnerId($lead->getOwnerId()->toNullableString())
                    ->setSourceId($lead->getSourceId()->toNullableString())
                    ->setCustomFields(self::sharedCustomFields($teamId, $lead))
                    ->setTeamId($teamId),
                $this->convertedById,
            );

            $wonStatus = self::wonStatus($teamId);

            UpdateLead::fromLead(
                $lead
                    ->setConvertedAt(now())
                    ->setStatusId($wonStatus->getId()->toNullableString() ?? $lead->getStatusId()->toNullableString()),
                $this->convertedById,
            );

            RecordActivity::for(
                type: ActivityTypeEnum::LeadConverted,
                userId: $this->convertedById,
                teamId: $teamId,
                subject: $model,
                details: ['name' => $lead->getDisplayName(), 'deal' => $deal->getDisplayName()],
            );

            return $deal;
        });
    }

    /**
     * @throws CouldNotFindLead
     */
    public static function fromLead(Lead $lead, LeadConversion $conversion, ?string $convertedById = null): Deal
    {
        return new self($lead, $conversion, $convertedById)->handle();
    }

    /**
     * @throws CouldNotFindLead
     */
    public function handle(): Deal
    {
        return $this->__invoke();
    }

    /**
     * @throws CouldNotFindLead
     */
    public function execute(): Deal
    {
        return $this->__invoke();
    }

    /**
     * The deal's company: a new one named as asked (or after the lead's
     * organisation) with the lead's website, one of the team's, or none.
     */
    private function customer(Lead $lead, string $teamId): ?Customer
    {
        return match ($this->conversion->company) {
            LeadConversionChoiceEnum::New => CreateCustomer::fromCustomer(Customer::new()
                ->setTeamId($teamId)
                ->setName($this->conversion->customerName ?? $lead->getOrganization()->toNullableString() ?? $lead->getDisplayName())
                ->setWebsite($lead->getWebsite()->toNullableString())
                ->setStatus(CustomerStatusEnum::Active)
                ->setIsSample(false)),
            LeadConversionChoiceEnum::Existing => FindCustomer::byIdForTeam($this->conversion->customerId, $teamId),
            LeadConversionChoiceEnum::None => null,
        };
    }

    /**
     * A contact made from the lead's person, at the deal's company. They are
     * the company's main contact when the company is new.
     */
    private function createContact(Lead $lead, string $teamId, ?Customer $customer): Contact
    {
        return CreateContact::fromContact(Contact::new()
            ->setTeamId($teamId)
            ->setCustomerId($customer?->getId()->toString())
            ->setFirstName($lead->getFirstName()->toNullableString())
            ->setLastName($lead->getLastName()->toNullableString())
            ->setEmail($lead->getEmail()->toNullableString())
            ->setMobilePhone($lead->getMobilePhone()->toNullableString())
            ->setWorkPhone($lead->getPhone()->toNullableString())
            ->setPosition($lead->getJobTitle()->toNullableString())
            ->setIsPrimary($this->conversion->company === LeadConversionChoiceEnum::New));
    }

    /**
     * The lead status a converted lead moves to: the default won one, else
     * the first live won one; empty when the team has none.
     */
    private static function wonStatus(string $teamId): Choice
    {
        $default = FindChoice::defaultForTeam($teamId, ChoiceListEnum::LeadStatus, LeadStatusCategoryEnum::Won->value);

        if ($default->getId()->isNotNull()) {
            return $default;
        }

        return FindChoice::listForTeam($teamId, ChoiceListEnum::LeadStatus)
            ->first(fn (Choice $status): bool => $status->hasCategory(LeadStatusCategoryEnum::Won));
    }

    /**
     * The lead's custom field values for the deal's fields of the same name
     * and type. A choice is carried over by its option's name, and is left
     * out when the deal's field has no option of that name; links to other
     * records are not carried over.
     */
    private static function sharedCustomFields(string $teamId, Lead $lead): CustomFieldValues
    {
        $values = $lead->getCustomFields()->toValues();
        $dealFields = [];

        foreach (FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Deal) as $field) {
            $dealFields[self::fieldKey($field)] = $field;
        }

        $shared = [];

        foreach (FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Lead) as $field) {
            $value = $values[$field->getId()->toString()] ?? null;
            $dealField = $dealFields[self::fieldKey($field)] ?? null;

            if ($value === null || $dealField === null) {
                continue;
            }

            $copied = match ($field->getType()->toEnum()) {
                CustomFieldTypeEnum::Relation => null,
                CustomFieldTypeEnum::Select => self::optionFor($field, $dealField, $value),
                CustomFieldTypeEnum::MultiSelect => is_array($value)
                    ? array_values(array_filter(array_map(fn (mixed $optionId): ?string => self::optionFor($field, $dealField, $optionId), $value))) ?: null
                    : null,
                default => $value,
            };

            if ($copied !== null) {
                $shared[$dealField->getId()->toString()] = $copied;
            }
        }

        return new CustomFieldValues($shared);
    }

    private static function fieldKey(CustomField $field): string
    {
        return mb_strtolower(trim($field->getName()->toString())).'|'.$field->getType()->toEnum()->value;
    }

    /**
     * The deal field's option with the same name as the lead field's chosen one.
     */
    private static function optionFor(CustomField $from, CustomField $to, mixed $optionId): ?string
    {
        $name = collect($from->getOptions()->toOptions())->firstWhere('id', $optionId)['name'] ?? null;

        if ($name === null) {
            return null;
        }

        return collect($to->getOptions()->toOptions())
            ->first(fn (array $option): bool => mb_strtolower($option['name']) === mb_strtolower($name))['id'] ?? null;
    }
}
