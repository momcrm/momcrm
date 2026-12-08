<?php

declare(strict_types=1);

namespace App\Lead\FormRequests;

use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldValueRules;
use App\CustomField\Properties\CustomFieldValues;
use App\Lead\Actions\FindLead;
use App\Lead\Actions\UpdateLead;
use App\Lead\Exceptions\CouldNotFindLead;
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

/**
 * Changes one or a few fields of a lead in place, as the cells of the leads
 * table and the fields on its page do. Fields left out keep their value,
 * and the result is checked as a whole: moving a lead to a lost status
 * needs a reason.
 */
final class PatchLeadFormRequest extends FormRequest
{
    /** The lead's own fields, as the form sends them. */
    private const array FIELDS = ['first_name', 'last_name', 'email', 'mobile_phone', 'phone', 'job_title', 'organization', 'website', 'employees', 'annual_revenue_in_cents', 'industry', 'status_id', 'source_id', 'owner_id', 'lost_reason_id', 'lost_notes'];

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
        $teamId = (string) $this->user()?->current_team_id;

        return [
            ...LeadValidationRules::fields($this, $teamId, $this->lead),
            ...CustomFieldValueRules::for($teamId, CustomFieldTargetEnum::Lead, $this->lead->getCustomFields()),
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
        $validated = $this->validated();
        $customFields = CustomFieldValues::getNameForValidation();

        $this->lead->setPropertyIfExists(Types::stringKeyed(Arr::except($validated, $customFields)));

        if (array_key_exists($customFields, $validated)) {
            $this->lead->setCustomFields(CustomFieldValueRules::merge(
                $this->lead->getTeamId()->toString(),
                CustomFieldTargetEnum::Lead,
                $this->lead->getCustomFields(),
                $validated[$customFields],
            ));
        }

        UpdateLead::fromLead($this->lead, (string) $this->user()?->id);

        return back();
    }

    /**
     * Runs before authorize(), so it loads the lead itself. Blank text is
     * saved as nothing.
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

        $this->merge(array_merge(Arr::only($this->lead->toSummary(), self::FIELDS), $sent));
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
