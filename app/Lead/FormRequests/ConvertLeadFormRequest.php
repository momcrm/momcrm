<?php

declare(strict_types=1);

namespace App\Lead\FormRequests;

use App\Choice\Actions\FindChoice;
use App\Contact\Contact;
use App\Customer\Customer;
use App\Deal\Deal;
use App\Deal\DealStatusCategoryEnum;
use App\Deal\DealValidationRules;
use App\Deal\Properties\AmountInCents;
use App\Deal\Properties\ContactId;
use App\Deal\Properties\Currency;
use App\Deal\Properties\CustomerId;
use App\Deal\Properties\ExpectedCloseOn;
use App\Deal\Properties\Name;
use App\Deal\Properties\StatusId;
use App\Lead\Actions\ConvertLead;
use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use App\Lead\LeadConversion;
use App\Lead\LeadConversionChoiceEnum;
use App\Lead\LeadStatusCategoryEnum;
use App\Shared\CurrencyEnum;
use App\Shared\Types;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;

/**
 * Converts a lead into a deal from the lead page's dialog, then opens the
 * deal. Making a company or a contact needs the right to add one.
 */
final class ConvertLeadFormRequest extends FormRequest
{
    /** The deal's fields the dialog sends. */
    private const array DEAL_FIELDS = ['name', 'status_id', 'amount_in_cents', 'currency', 'expected_close_on'];

    public Lead $lead;

    public function __construct()
    {
        parent::__construct();

        $this->lead = Lead::new();
    }

    /**
     * @throws CouldNotFindLead
     */
    public function authorize(): Response
    {
        $this->loadLead();

        Gate::authorize('create', Deal::class);

        if ($this->input('company') === LeadConversionChoiceEnum::New->value) {
            Gate::authorize('create', Customer::class);
        }

        if ($this->input('contact') === LeadConversionChoiceEnum::New->value) {
            Gate::authorize('create', Contact::class);
        }

        return Gate::authorize('update', $this->lead);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $deal = DealValidationRules::fields($this, (string) $this->user()?->current_team_id);

        return [
            'company' => ['required', Rule::enum(LeadConversionChoiceEnum::class)],
            'customer_id' => ['required_if:company,'.LeadConversionChoiceEnum::Existing->value, ...$deal[CustomerId::getNameForValidation()]],
            'customer_name' => ['required_if:company,'.LeadConversionChoiceEnum::New->value, 'nullable', 'string', 'max:255'],
            'contact' => ['required', Rule::enum(LeadConversionChoiceEnum::class)],
            'contact_id' => ['required_if:contact,'.LeadConversionChoiceEnum::Existing->value, ...$deal[ContactId::getNameForValidation()]],
            Name::getNameForValidation() => ['nullable', 'string', 'max:255'],
            StatusId::getNameForValidation() => $deal[StatusId::getNameForValidation()],
            AmountInCents::getNameForValidation() => $deal[AmountInCents::getNameForValidation()],
            Currency::getNameForValidation() => ['nullable', Rule::enum(CurrencyEnum::class)],
            ExpectedCloseOn::getNameForValidation() => $deal[ExpectedCloseOn::getNameForValidation()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...DealValidationRules::messages(),
            'customer_id.required_if' => __('Choose the company.'),
            'customer_name.required_if' => __('Give the new company a name.'),
            'contact_id.required_if' => __('Choose the contact.'),
        ];
    }

    /**
     * A lost lead isn't converted, a new contact needs a company and a first
     * name, and a new deal can't start lost.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $teamId = (string) $this->user()?->current_team_id;

            if (FindChoice::byIdForTeam($this->lead->getStatusId()->toNullableString(), $teamId)->hasCategory(LeadStatusCategoryEnum::Lost)) {
                $validator->errors()->add('lead', __('A lost lead cannot be converted. Move it to another status first.'));
            }

            if ($this->input('contact') === LeadConversionChoiceEnum::New->value) {
                if ($this->input('company') === LeadConversionChoiceEnum::None->value) {
                    $validator->errors()->add('contact', __('A new contact needs a company. Make or choose one, or choose no contact.'));
                } elseif ($this->lead->getFirstName()->isNull()) {
                    $validator->errors()->add('contact', __('The lead has no first name to make a contact from. Choose a contact, or none.'));
                }
            }

            if (FindChoice::byIdForTeam(Types::nullableString($this->input('status_id')), $teamId)->hasCategory(DealStatusCategoryEnum::Lost)) {
                $validator->errors()->add('status_id', __('A new deal cannot start lost.'));
            }
        }];
    }

    /**
     * @throws CouldNotFindLead
     */
    public function process(): RedirectResponse
    {
        $validated = $this->validated();
        $deal = ConvertLead::fromLead(
            $this->lead,
            new LeadConversion(
                company: LeadConversionChoiceEnum::from(Types::string($validated['company'])),
                contact: LeadConversionChoiceEnum::from(Types::string($validated['contact'])),
                deal: Deal::new()->setPropertyIfExists(Types::stringKeyed(Arr::only($validated, self::DEAL_FIELDS))),
                customerId: Types::nullableString($validated['customer_id'] ?? null),
                customerName: Types::nullableString($validated['customer_name'] ?? null),
                contactId: Types::nullableString($validated['contact_id'] ?? null),
            ),
            (string) $this->user()?->id,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is now a deal.', ['name' => $this->lead->getDisplayName()])]);

        return to_route('deals.show', $deal->getId()->toString());
    }

    /**
     * Blank text is sent as nothing.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(array_map(
            fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : $value,
            $this->only(['customer_id', 'customer_name', 'contact_id', ...self::DEAL_FIELDS]),
        ));
    }

    /**
     * @throws CouldNotFindLead
     */
    private function loadLead(): void
    {
        if ($this->lead->isNull()) {
            $this->lead = FindLead::byIdForTeam((string) $this->route('lead'), $this->user()?->current_team_id);
        }

        if ($this->lead->isNull()) {
            throw CouldNotFindLead::notFound();
        }
    }
}
