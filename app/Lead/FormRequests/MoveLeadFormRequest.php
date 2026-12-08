<?php

declare(strict_types=1);

namespace App\Lead\FormRequests;

use App\Lead\Actions\FindLead;
use App\Lead\Actions\MoveLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use App\Lead\LeadValidationRules;
use App\Lead\Properties\LostNotes;
use App\Lead\Properties\LostReasonId;
use App\Lead\Properties\Position;
use App\Lead\Properties\StatusId;
use App\Shared\Types;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Moves a lead on the board: to a status's column, at a place in it. A
 * lost status needs a reason, sent with the move or already on the lead.
 */
final class MoveLeadFormRequest extends FormRequest
{
    /** The fields a move may change besides the lead's place. */
    private const array FIELDS = ['status_id', 'lost_reason_id', 'lost_notes'];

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

        return Gate::authorize('update', $this->lead);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $fields = LeadValidationRules::fields($this, (string) $this->user()?->current_team_id, $this->lead);

        return [
            StatusId::getNameForValidation() => ['required', ...$fields[StatusId::getNameForValidation()]],
            LostReasonId::getNameForValidation() => $fields[LostReasonId::getNameForValidation()],
            LostNotes::getNameForValidation() => $fields[LostNotes::getNameForValidation()],
            Position::getNameForValidation() => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return LeadValidationRules::messages();
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => LeadValidationRules::checkLostReason($validator, (string) $this->user()?->current_team_id, Types::stringKeyed($this->all()))];
    }

    public function process(): RedirectResponse
    {
        $this->lead
            ->setLostReasonId($this->input(LostReasonId::getNameForValidation()))
            ->setLostNotes($this->input(LostNotes::getNameForValidation()));

        MoveLead::to(
            $this->lead,
            $this->string(StatusId::getNameForValidation())->toString(),
            $this->integer(Position::getNameForValidation()),
            movedById: (string) $this->user()?->id,
        );

        return back();
    }

    /**
     * Runs before authorize(), so it loads the lead itself. A lost reason
     * or notes left out keep the lead's own; blank text is saved as
     * nothing.
     *
     * @throws CouldNotFindLead
     */
    protected function prepareForValidation(): void
    {
        $this->loadLead();

        $sent = array_map(
            fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : $value,
            $this->only(self::FIELDS),
        );

        $this->merge(array_merge(Arr::only($this->lead->toSummary(), [LostReasonId::getNameForValidation(), LostNotes::getNameForValidation()]), $sent));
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
