<?php

declare(strict_types=1);

namespace App\Contact\FormRequests;

use App\Contact\Actions\FindContact;
use App\Contact\Actions\UpdateContact;
use App\Contact\Contact;
use App\Contact\ContactSheetReturn;
use App\Contact\ContactValidationRules;
use App\Contact\Exceptions\CouldNotFindContact;
use App\Contact\Properties\IsPrimary;
use App\Contact\Properties\PortalAccess;
use App\Contact\Properties\ReceivesInvoices;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

final class UpdateContactFormRequest extends FormRequest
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
        $this->contact = FindContact::byIdForTeam((string) $this->route('contact'), $this->user()?->current_team_id);

        if ($this->contact->isNull()) {
            throw CouldNotFindContact::notFound();
        }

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
        $customFields = CustomFieldValueRules::merge($this->contact->getTeamId()->toString(), CustomFieldTargetEnum::Contact, $this->contact->getCustomFields(), $validated[CustomFieldValues::getNameForValidation()] ?? []);
        $contact = UpdateContact::fromContact(
            $this->contact
                ->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, CustomFieldValues::getNameForValidation())))
                ->setCustomFields($customFields)
                ->setIsPrimary($this->boolean(IsPrimary::getNameForValidation()))
                ->setReceivesInvoices($this->boolean(ReceivesInvoices::getNameForValidation()))
                ->setPortalAccess($this->boolean(PortalAccess::getNameForValidation())),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name saved.', ['name' => $contact->getFullName()])]);

        return redirect()->to(ContactSheetReturn::to($contact->getCustomerId()->toString(), $contact->getId()->toString()));
    }
}
