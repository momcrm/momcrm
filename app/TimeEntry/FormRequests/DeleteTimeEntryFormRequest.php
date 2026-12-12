<?php

declare(strict_types=1);

namespace App\TimeEntry\FormRequests;

use App\Charge\Actions\FindCharge;
use App\Ticket\Actions\FindTicket;
use App\TimeEntry\Actions\DeleteTimeEntry;
use App\TimeEntry\Actions\FindTimeEntry;
use App\TimeEntry\Exceptions\CouldNotFindTimeEntry;
use App\TimeEntry\Properties\Minutes;
use App\TimeEntry\TimeEntry;
use App\TimeEntry\TimeEntryAccess;
use App\User\UserEloquentModel;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;
use Inertia\Inertia;

/**
 * Deletes time from a ticket, with the charge that bills it, unless that
 * charge is on an invoice.
 */
final class DeleteTimeEntryFormRequest extends FormRequest
{
    public TimeEntry $timeEntry;

    public function __construct()
    {
        parent::__construct();

        $this->timeEntry = TimeEntry::new();
    }

    /**
     * @throws CouldNotFindTimeEntry
     */
    public function authorize(): Response
    {
        $teamId = $this->user()?->current_team_id;
        $this->timeEntry = FindTimeEntry::byIdForTeam((string) $this->route('timeEntry'), $teamId);
        $ticket = FindTicket::byIdForTeam($this->timeEntry->getTicketId()->toNullableString(), $teamId);

        if ($this->timeEntry->isNull() || $ticket->isNull()) {
            throw CouldNotFindTimeEntry::notFound();
        }

        Gate::authorize('update', $ticket);

        $charge = FindCharge::byIdForTeam($this->timeEntry->getChargeId()->toNullableString(), $this->timeEntry->getTeamId()->toString());

        $user = $this->user();

        return $user instanceof UserEloquentModel && TimeEntryAccess::mayDelete($user, $this->timeEntry, $ticket, $charge)
            ? Response::allow()
            : Response::deny(__("Only an owner or admin can delete someone else's time."));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $chargeId = $this->timeEntry->getChargeId()->toNullableString();
            $billedOn = $chargeId === null ? null : FindCharge::billedInvoices([$chargeId])[$chargeId] ?? null;

            if ($billedOn !== null) {
                $validator->errors()->add('time_entry', __('It is on :reference. Void that invoice first.', ['reference' => $billedOn['reference']]));
            }
        }];
    }

    public function process(): RedirectResponse
    {
        DeleteTimeEntry::fromTimeEntry($this->timeEntry);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':time deleted.', ['time' => Minutes::format($this->timeEntry->getMinutes()->toInteger())])]);

        return back();
    }
}
