<?php

declare(strict_types=1);

namespace App\LeadForm\FormRequests;

use App\Choice\ChoiceAccess;
use App\LeadForm\Actions\FindLeadForm;
use App\LeadForm\Actions\SaveLeadForm;
use App\LeadForm\LeadFormFieldEnum;
use App\LeadForm\Properties\Fields;
use App\LeadForm\Properties\IsEnabled;
use App\LeadForm\Properties\OwnerId;
use App\LeadForm\Properties\ThankYouMessage;
use App\Shared\Table;
use App\Shared\Types;
use App\Team\Exceptions\CouldNotViewTeam;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;

/**
 * Saves the team's lead form: whether it is on, what it asks for, who its
 * leads go to and what it says once sent. Owners and admins only.
 */
final class UpdateLeadFormFormRequest extends FormRequest
{
    /**
     * @throws CouldNotViewTeam
     */
    public function authorize(): Response
    {
        return ChoiceAccess::authorize($this);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        return [
            IsEnabled::getNameForValidation() => IsEnabled::getValidationRulesForCreate($this),
            Fields::getNameForValidation() => ['present', 'array:'.implode(',', LeadFormFieldEnum::values())],
            Fields::getNameForValidation().'.*' => ['boolean'],
            OwnerId::getNameForValidation() => [
                'nullable',
                'uuid',
                Rule::exists(Table::TeamUser->value, 'user_id')->where('team_id', (string) $this->user()?->current_team_id),
            ],
            ThankYouMessage::getNameForValidation() => ThankYouMessage::getValidationRulesForCreate($this),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Fields::getNameForValidation().'.array' => __('Choose from the fields the form can ask for.'),
            OwnerId::getNameForValidation().'.exists' => __('Choose someone in your team.'),
        ];
    }

    /**
     * Every lead needs a name, so the form asks for a first name or an
     * organisation.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $fields = $this->input(Fields::getNameForValidation());

            if (is_array($fields) && ! array_key_exists(LeadFormFieldEnum::FirstName->value, $fields) && ! array_key_exists(LeadFormFieldEnum::Organization->value, $fields)) {
                $validator->errors()->add(Fields::getNameForValidation(), __('Ask for a first name or an organisation, so every lead has a name.'));
            }
        }];
    }

    /**
     * @throws CouldNotViewTeam
     */
    public function process(): RedirectResponse
    {
        $teamId = ChoiceAccess::team($this)->getId()->toString();
        $fields = [];

        foreach (Types::stringKeyed($this->validated()[Fields::getNameForValidation()] ?? []) as $name => $isRequired) {
            $fields[$name] = (bool) $isRequired;
        }

        SaveLeadForm::fromLeadForm(
            FindLeadForm::forTeam($teamId)
                ->setTeamId($teamId)
                ->setIsEnabled($this->boolean(IsEnabled::getNameForValidation()))
                ->setFields($fields)
                ->setOwnerId($this->validated()[OwnerId::getNameForValidation()] ?? null)
                ->setThankYouMessage($this->validated()[ThankYouMessage::getNameForValidation()] ?? null),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Lead form saved.')]);

        return back();
    }

    protected function prepareForValidation(): void
    {
        $message = $this->input(ThankYouMessage::getNameForValidation());

        $this->merge([ThankYouMessage::getNameForValidation() => is_string($message) && trim($message) !== '' ? trim($message) : null]);
    }
}
