<?php

declare(strict_types=1);

namespace App\Contact\FormRequests;

use App\Contact\Actions\FindContact;
use App\Contact\Actions\UpdateContact;
use App\Contact\Contact;
use App\Contact\ContactValidationRules;
use App\Contact\Exceptions\CouldNotFindContact;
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
 * Changes one or a few fields of a contact in place, as the cells of the
 * contacts table do. Fields left out keep their value, and the result is
 * checked with the same rules as the contact's edit form.
 */
final class PatchContactFormRequest extends FormRequest
{
    public Contact $contact;

    public function __construct()
    {
        parent::__construct();

        $this->contact = Contact::new();
    }

    /**
     * @throws CouldNotFindContact
     */
    public function authorize(): Response
    {
        $this->loadContact();

        return Gate::authorize('update', $this->contact);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $teamId = (string) $this->user()?->current_team_id;

        return [
            ...ContactValidationRules::forUpdate($this, $teamId, $this->contact),
            ...CustomFieldValueRules::for($teamId, CustomFieldTargetEnum::Contact, $this->contact->getCustomFields()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ContactValidationRules::messages();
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
        $validated = $this->validated();

        $customFields = CustomFieldValues::getNameForValidation();
        $this->contact->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, $customFields)));

        if (array_key_exists($customFields, $validated)) {
            $this->contact->setCustomFields(CustomFieldValueRules::merge(
                $this->contact->getTeamId()->toString(),
                CustomFieldTargetEnum::Contact,
                $this->contact->getCustomFields(),
                $validated[$customFields],
            ));
        }

        UpdateContact::fromContact($this->contact);

        return back();
    }

    /**
     * Runs before authorize(), so it loads the contact itself.
     *
     * @throws CouldNotFindContact
     */
    protected function prepareForValidation(): void
    {
        $this->loadContact();

        $this->merge(array_merge(
            Arr::only($this->contact->toSummary(), ['customer_id', 'first_name', 'last_name', 'email', 'position', 'work_phone', 'mobile_phone', 'is_primary', 'receives_invoices', 'contact_role_id', 'portal_access']),
            $this->all(),
        ));
    }

    /**
     * @throws CouldNotFindContact
     */
    private function loadContact(): void
    {
        if ($this->contact->isNull()) {
            $this->contact = FindContact::byIdForTeam((string) $this->route('contact'), $this->user()?->current_team_id);
        }

        if ($this->contact->isNull()) {
            throw CouldNotFindContact::notFound();
        }
    }
}
