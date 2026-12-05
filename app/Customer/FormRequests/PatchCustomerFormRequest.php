<?php

declare(strict_types=1);

namespace App\Customer\FormRequests;

use App\Customer\Actions\FindCustomer;
use App\Customer\Actions\UpdateCustomer;
use App\Customer\Customer;
use App\Customer\CustomerValidationRules;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Changes one or a few fields of a customer in place, as the cells of the
 * companies table do. Fields left out keep their value, and the result is
 * checked with the same rules as the full edit form.
 */
final class PatchCustomerFormRequest extends FormRequest
{
    public Customer $customer;

    public function __construct()
    {
        parent::__construct();

        $this->customer = Customer::new();
    }

    /**
     * @throws CouldNotFindCustomer
     */
    public function authorize(): Response
    {
        $this->loadCustomer();

        return Gate::authorize('update', $this->customer);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $teamId = (string) $this->user()?->current_team_id;

        return [
            ...CustomerValidationRules::for($this, $teamId, $this->customer),
            ...CustomFieldValueRules::for($teamId, CustomFieldTargetEnum::Customer, $this->customer->getCustomFields()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return CustomerValidationRules::messages();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CustomFieldValueRules::attributes((string) $this->user()?->current_team_id, CustomFieldTargetEnum::Customer);
    }

    public function process(): RedirectResponse
    {
        $validated = $this->validated();

        $customFields = CustomFieldValues::getNameForValidation();
        $this->customer->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, $customFields)));

        if (array_key_exists($customFields, $validated)) {
            $this->customer->setCustomFields(CustomFieldValueRules::merge(
                $this->customer->getTeamId()->toString(),
                CustomFieldTargetEnum::Customer,
                $this->customer->getCustomFields(),
                $validated[$customFields],
            ));
        }

        UpdateCustomer::fromCustomer($this->customer);

        return back();
    }

    /**
     * Runs before authorize(), so it loads the customer itself.
     *
     * @throws CouldNotFindCustomer
     */
    protected function prepareForValidation(): void
    {
        $this->loadCustomer();

        $this->merge(array_merge(
            Arr::only($this->customer->toSummary(), ['name', 'type_id', 'prefix', 'tax_id', 'tax_id_label', 'email', 'phone', 'website', 'status', 'billing_type', 'days_to_pay', 'currency', 'notes']),
            $this->all(),
            CustomerValidationRules::prepare($this),
        ));
    }

    /**
     * @throws CouldNotFindCustomer
     */
    private function loadCustomer(): void
    {
        if ($this->customer->isNull()) {
            $this->customer = FindCustomer::byIdForTeam((string) $this->route('customer'), $this->user()?->current_team_id);
        }

        if ($this->customer->isNull()) {
            throw CouldNotFindCustomer::notFound();
        }
    }
}
