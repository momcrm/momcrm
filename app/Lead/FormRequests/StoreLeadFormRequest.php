<?php

declare(strict_types=1);

namespace App\Lead\FormRequests;

use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Lead\Actions\CreateLead;
use App\Lead\Lead;
use App\Lead\LeadValidationRules;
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
 * Adds a lead from the new-lead dialog, then opens it.
 */
final class StoreLeadFormRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::authorize('create', Lead::class);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $teamId = (string) $this->user()?->current_team_id;

        return [
            ...LeadValidationRules::fields($this, $teamId),
            ...CustomFieldValueRules::for($teamId, CustomFieldTargetEnum::Lead),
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
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return CustomFieldValueRules::attributes((string) $this->user()?->current_team_id, CustomFieldTargetEnum::Lead);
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
        $lead = $this->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name added.', ['name' => $lead->getDisplayName()])]);

        return to_route('leads.show', $lead->getId()->toString());
    }

    /**
     * Saves it without answering the browser, which is all an AI app needs.
     */
    public function save(): Lead
    {
        $teamId = (string) $this->user()?->current_team_id;
        $validated = $this->validated();

        return CreateLead::fromLead(
            Lead::new()
                ->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, CustomFieldValues::getNameForValidation())))
                ->setCustomFields(CustomFieldValueRules::merge($teamId, CustomFieldTargetEnum::Lead, new CustomFieldValues(null), $validated[CustomFieldValues::getNameForValidation()] ?? []))
                ->setTeamId($teamId),
            (string) $this->user()?->id,
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_map(
            fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : $value,
            $this->only(['first_name', 'last_name', 'email', 'mobile_phone', 'phone', 'job_title', 'organization', 'website', 'employees', 'industry', 'status_id', 'source_id', 'owner_id', 'lost_reason_id', 'lost_notes']),
        ));
    }
}
