<?php

declare(strict_types=1);

namespace App\Contact\FormRequests;

use App\Contact\Actions\CreateContact;
use App\Contact\Contact;
use App\Contact\ContactValidationRules;
use App\Contact\Properties\CustomerId;
use App\Contact\Properties\Email;
use App\Contact\Properties\FirstName;
use App\Contact\Properties\IsPrimary;
use App\Contact\Properties\LastName;
use App\Contact\Properties\MobilePhone;
use App\Contact\Properties\PortalAccess;
use App\Contact\Properties\Position;
use App\Contact\Properties\ReceivesInvoices;
use App\Contact\Properties\WorkPhone;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Shared\Table;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

final class StoreContactFormRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::authorize('create', Contact::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            CustomerId::getNameForValidation() => [
                ...CustomerId::getValidationRulesForCreate($this),
                Rule::exists(Table::Customers->value, 'id')->where('team_id', $this->user()?->current_team_id),
            ],
            FirstName::getNameForValidation() => FirstName::getValidationRulesForCreate($this),
            LastName::getNameForValidation() => LastName::getValidationRulesForCreate($this),
            Email::getNameForValidation() => Email::getValidationRulesForCreate($this),
            Position::getNameForValidation() => Position::getValidationRulesForCreate($this),
            WorkPhone::getNameForValidation() => WorkPhone::getValidationRulesForCreate($this),
            MobilePhone::getNameForValidation() => MobilePhone::getValidationRulesForCreate($this),
            IsPrimary::getNameForValidation() => IsPrimary::getValidationRulesForCreate($this),
            ReceivesInvoices::getNameForValidation() => ReceivesInvoices::getValidationRulesForCreate($this),
            ...ContactValidationRules::portal($this, (string) $this->user()?->current_team_id),
            ...CustomFieldValueRules::for((string) $this->user()?->current_team_id, CustomFieldTargetEnum::Contact),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            CustomerId::getNameForValidation().'.required' => __('Choose the company this contact works for.'),
            CustomerId::getNameForValidation().'.exists' => __('Choose the company this contact works for.'),
            ...ContactValidationRules::messages(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CustomFieldValueRules::attributes((string) $this->user()?->current_team_id, CustomFieldTargetEnum::Contact);
    }

    public function process(): RedirectResponse
    {
        $contact = $this->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added.', ['name' => $contact->getFullName()])]);

        return to_route('customers.contacts', $contact->getCustomerId()->toString());
    }

    /**
     * Saves it without answering the browser, which is all an AI app needs.
     */
    public function save(): Contact
    {
        $validated = $this->validated();

        return CreateContact::fromContact(
            Contact::new()
                ->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, CustomFieldValues::getNameForValidation())))
                ->setCustomFields(CustomFieldValueRules::merge((string) $this->user()?->current_team_id, CustomFieldTargetEnum::Contact, new CustomFieldValues(null), $validated[CustomFieldValues::getNameForValidation()] ?? []))
                ->setIsPrimary($this->boolean(IsPrimary::getNameForValidation()))
                ->setReceivesInvoices($this->boolean(ReceivesInvoices::getNameForValidation()))
                ->setPortalAccess($this->boolean(PortalAccess::getNameForValidation()))
                ->setTeamId($this->user()?->current_team_id),
        );
    }
}
