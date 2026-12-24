<?php

declare(strict_types=1);

namespace App\EmailPreference\FormRequests;

use App\Contact\Actions\FindContact;
use App\Contact\Contact;
use App\Contact\Exceptions\CouldNotFindContact;
use App\EmailPreference\EmailPreferenceStatusEnum;
use App\EmailPreference\Properties\Status;
use App\EmailPreference\StaffEmailPreference;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Subscribes a contact to the team's marketing emails or unsubscribes them,
 * by their email address. Anyone who may change the contact may.
 */
final class UpdateContactEmailPreferenceFormRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return StaffEmailPreference::rules();
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        $status = EmailPreferenceStatusEnum::from($this->string(Status::getNameForValidation())->toString());

        StaffEmailPreference::set(
            $this->contact->getTeamId()->toString(),
            $this->contact->getEmail()->toNullableString(),
            $status,
            $this->user()?->id,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => match ($status) {
            EmailPreferenceStatusEnum::Subscribed => __('Subscribed to marketing emails.'),
            EmailPreferenceStatusEnum::Unsubscribed => __('Unsubscribed from marketing emails.'),
        }]);

        return back();
    }
}
