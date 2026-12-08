<?php

declare(strict_types=1);

namespace App\Deal\FormRequests;

use App\Deal\Actions\FindDeal;
use App\Deal\Actions\MoveDeal;
use App\Deal\Deal;
use App\Deal\DealValidationRules;
use App\Deal\Exceptions\CouldNotFindDeal;
use App\Deal\Properties\LostNotes;
use App\Deal\Properties\LostReasonId;
use App\Deal\Properties\Position;
use App\Deal\Properties\StatusId;
use App\Shared\Types;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Moves a deal on the board: to a status's column, at a place in it. A
 * lost status needs a reason, sent with the move or already on the deal.
 */
final class MoveDealFormRequest extends FormRequest
{
    /** The fields a move may change besides the deal's place. */
    private const array FIELDS = ['status_id', 'lost_reason_id', 'lost_notes'];

    public Deal $deal;

    public function __construct()
    {
        parent::__construct();

        $this->deal = Deal::new();
    }

    /**
     * @throws CouldNotFindDeal
     */
    public function authorize(): Response
    {
        $this->loadDeal();

        return Gate::authorize('update', $this->deal);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $fields = DealValidationRules::fields($this, (string) $this->user()?->current_team_id, $this->deal);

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
        return DealValidationRules::messages();
    }

    /**
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => DealValidationRules::checkLostReason($validator, (string) $this->user()?->current_team_id, Types::stringKeyed($this->all()))];
    }

    public function process(): RedirectResponse
    {
        $this->deal
            ->setLostReasonId($this->input(LostReasonId::getNameForValidation()))
            ->setLostNotes($this->input(LostNotes::getNameForValidation()));

        MoveDeal::to(
            $this->deal,
            $this->string(StatusId::getNameForValidation())->toString(),
            $this->integer(Position::getNameForValidation()),
            movedById: (string) $this->user()?->id,
        );

        return back();
    }

    /**
     * Runs before authorize(), so it loads the deal itself. A lost reason
     * or notes left out keep the deal's own; blank text is saved as
     * nothing.
     *
     * @throws CouldNotFindDeal
     */
    protected function prepareForValidation(): void
    {
        $this->loadDeal();

        $sent = array_map(
            fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : $value,
            $this->only(self::FIELDS),
        );

        $this->merge(array_merge(Arr::only($this->deal->toSummary(), [LostReasonId::getNameForValidation(), LostNotes::getNameForValidation()]), $sent));
    }

    /**
     * @throws CouldNotFindDeal
     */
    private function loadDeal(): void
    {
        if ($this->deal->isNull()) {
            $this->deal = FindDeal::byIdForTeam((string) $this->route('deal'), $this->user()?->current_team_id);
        }

        if ($this->deal->isNull()) {
            throw CouldNotFindDeal::notFound();
        }
    }
}
