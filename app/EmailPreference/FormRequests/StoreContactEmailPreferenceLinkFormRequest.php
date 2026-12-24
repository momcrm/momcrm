<?php

declare(strict_types=1);

namespace App\EmailPreference\FormRequests;

use App\Contact\Actions\FindContact;
use App\Contact\Contact;
use App\Contact\Exceptions\CouldNotFindContact;
use App\EmailPreference\StaffEmailPreference;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Gives the link to a contact's own email preferences page, to send to them.
 * The link lets its holder subscribe and unsubscribe that address, so only
 * those who may change the contact get it.
 */
final class StoreContactEmailPreferenceLinkFormRequest extends FormRequest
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
        return [];
    }

    /**
     * @throws ValidationException
     */
    public function process(): JsonResponse
    {
        return response()->json([
            'url' => StaffEmailPreference::link($this->contact->getTeamId()->toString(), $this->contact->getEmail()->toNullableString()),
        ]);
    }
}
