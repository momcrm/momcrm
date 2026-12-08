<?php

declare(strict_types=1);

namespace App\Deal\FormRequests;

use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Deal\Actions\FindDeal;
use App\Deal\Actions\UpdateDeal;
use App\Deal\Deal;
use App\Deal\DealValidationRules;
use App\Deal\Exceptions\CouldNotFindDeal;
use App\Shared\Types;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Changes one or a few fields of a deal in place, as the cells of the deals
 * table and the fields on its page do. Fields left out keep their value,
 * and the result is checked as a whole: moving a deal to a lost status
 * needs a reason.
 */
final class PatchDealFormRequest extends FormRequest
{
    /** The deal's own fields, as the form sends them. */
    private const array FIELDS = ['name', 'customer_id', 'contact_id', 'amount_in_cents', 'currency', 'probability', 'expected_close_on', 'status_id', 'source_id', 'owner_id', 'lost_reason_id', 'lost_notes'];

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
        $teamId = (string) $this->user()?->current_team_id;

        return [
            ...DealValidationRules::fields($this, $teamId, $this->deal),
            ...CustomFieldValueRules::for($teamId, CustomFieldTargetEnum::Deal, $this->deal->getCustomFields()),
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
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CustomFieldValueRules::attributes((string) $this->user()?->current_team_id, CustomFieldTargetEnum::Deal);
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
        $validated = $this->validated();
        $customFields = CustomFieldValues::getNameForValidation();

        $this->deal->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, $customFields)));

        if (array_key_exists($customFields, $validated)) {
            $this->deal->setCustomFields(CustomFieldValueRules::merge(
                $this->deal->getTeamId()->toString(),
                CustomFieldTargetEnum::Deal,
                $this->deal->getCustomFields(),
                $validated[$customFields],
            ));
        }

        UpdateDeal::fromDeal($this->deal, (string) $this->user()?->id);

        return back();
    }

    /**
     * Runs before authorize(), so it loads the deal itself. Blank text is
     * saved as nothing.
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

        $this->merge(array_merge(Arr::only($this->deal->toSummary(), self::FIELDS), $sent));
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
