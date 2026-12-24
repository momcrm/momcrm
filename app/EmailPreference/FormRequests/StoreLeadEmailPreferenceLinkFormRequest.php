<?php

declare(strict_types=1);

namespace App\EmailPreference\FormRequests;

use App\EmailPreference\StaffEmailPreference;
use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Gives the link to a lead's own email preferences page, to send to them.
 * The link lets its holder subscribe and unsubscribe that address, so only
 * those who may change the lead get it.
 */
final class StoreLeadEmailPreferenceLinkFormRequest extends FormRequest
{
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
        $this->lead = FindLead::byIdForTeam((string) $this->route('lead'), $this->user()?->current_team_id);

        if ($this->lead->isNull()) {
            throw CouldNotFindLead::notFound();
        }

        return Gate::authorize('update', $this->lead);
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
            'url' => StaffEmailPreference::link($this->lead->getTeamId()->toString(), $this->lead->getEmail()->toNullableString()),
        ]);
    }
}
