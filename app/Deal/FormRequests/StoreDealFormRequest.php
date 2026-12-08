<?php

declare(strict_types=1);

namespace App\Deal\FormRequests;

use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Deal\Actions\CreateDeal;
use App\Deal\Deal;
use App\Deal\DealValidationRules;
use App\Shared\CurrencyEnum;
use App\Shared\Types;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;
use Inertia\Inertia;

/**
 * Adds a deal from the new-deal dialog, then opens it.
 */
final class StoreDealFormRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::authorize('create', Deal::class);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $teamId = (string) $this->user()?->current_team_id;

        return [
            ...DealValidationRules::fields($this, $teamId),
            ...CustomFieldValueRules::for($teamId, CustomFieldTargetEnum::Deal),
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
        $teamId = (string) $this->user()?->current_team_id;
        $validated = $this->validated();
        $deal = CreateDeal::fromDeal(
            Deal::new()
                ->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, CustomFieldValues::getNameForValidation())))
                ->setCustomFields(CustomFieldValueRules::merge($teamId, CustomFieldTargetEnum::Deal, new CustomFieldValues(null), $validated[CustomFieldValues::getNameForValidation()] ?? []))
                ->setTeamId($teamId),
            (string) $this->user()?->id,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added.', ['name' => $deal->getDisplayName()])]);

        return to_route('deals.show', $deal->getId()->toString());
    }

    /**
     * Blank text is saved as nothing, and a deal sent with no currency is
     * in its company's, or else the app's default.
     */
    protected function prepareForValidation(): void
    {
        $sent = array_map(
            fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : $value,
            $this->only(['name', 'customer_id', 'contact_id', 'amount_in_cents', 'currency', 'probability', 'expected_close_on', 'status_id', 'source_id', 'owner_id', 'lost_reason_id', 'lost_notes']),
        );

        if (($sent['currency'] ?? null) === null) {
            $customerCurrency = is_string($sent['customer_id'] ?? null)
                ? CustomerEloquentModel::query()->whereKey($sent['customer_id'])->value('currency')
                : null;
            $sent['currency'] = is_string($customerCurrency) ? $customerCurrency : CurrencyEnum::default()->value;
        }

        $this->merge($sent);
    }
}
