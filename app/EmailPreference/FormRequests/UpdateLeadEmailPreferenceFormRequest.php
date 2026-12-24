<?php

declare(strict_types=1);

namespace App\EmailPreference\FormRequests;

use App\EmailPreference\EmailPreferenceStatusEnum;
use App\EmailPreference\Properties\Status;
use App\EmailPreference\StaffEmailPreference;
use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Subscribes a lead to the team's marketing emails or unsubscribes them,
 * by their email address. Anyone who may change the lead may.
 */
final class UpdateLeadEmailPreferenceFormRequest extends FormRequest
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
        return StaffEmailPreference::rules();
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        $status = EmailPreferenceStatusEnum::from($this->string(Status::getNameForValidation())->toString());

        StaffEmailPreference::set(
            $this->lead->getTeamId()->toString(),
            $this->lead->getEmail()->toNullableString(),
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
