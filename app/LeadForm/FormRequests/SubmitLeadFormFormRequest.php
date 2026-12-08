<?php

declare(strict_types=1);

namespace App\LeadForm\FormRequests;

use App\Lead\Properties\Email;
use App\Lead\Properties\FirstName;
use App\Lead\Properties\LastName;
use App\Lead\Properties\Organization;
use App\Lead\Properties\Phone;
use App\Lead\Properties\Website;
use App\LeadForm\Actions\SubmitLeadForm;
use App\LeadForm\Exceptions\CouldNotFindLeadForm;
use App\LeadForm\LeadForm;
use App\LeadForm\LeadFormFieldEnum;
use App\LeadForm\LeadFormPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Someone filling in a team's lead form, from its own page or from the
 * team's website, as a form post or as JSON. Anyone may; only the fields
 * the form asks for are kept. A bot that fills in the hidden `fax` field is
 * thanked as if it were a person, and nothing is kept.
 */
final class SubmitLeadFormFormRequest extends FormRequest
{
    /** The field people never see, which only bots fill in. */
    public const string HONEYPOT = 'fax';

    public LeadForm $form;

    public function __construct()
    {
        parent::__construct();

        $this->form = LeadForm::new();
    }

    /**
     * @throws CouldNotFindLeadForm
     */
    public function authorize(): bool
    {
        $this->form = LeadFormPage::form((string) $this->route('token'));

        return true;
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        $shown = $this->form->getFields()->toShown();
        $rules = [];

        foreach ($shown as $name => $isRequired) {
            $rules[$name] = [
                ...self::withoutNullable(self::rulesFor(LeadFormFieldEnum::from($name))),
                $isRequired ? 'required' : 'nullable',
            ];
        }

        // Without a first name to ask for, the organisation names the lead.
        if (! array_key_exists(LeadFormFieldEnum::FirstName->value, $shown) && array_key_exists(LeadFormFieldEnum::Organization->value, $shown)) {
            $rules[LeadFormFieldEnum::Organization->value] = [...self::withoutNullable($rules[LeadFormFieldEnum::Organization->value]), 'required'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            FirstName::getNameForValidation().'.required_without' => __('Give your name or your organisation.'),
            Website::getNameForValidation().'.url' => __('Enter the website address, such as example.com.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (LeadFormFieldEnum::cases() as $field) {
            $attributes[$field->value] = mb_strtolower($field->label());
        }

        return $attributes;
    }

    public function process(): JsonResponse|RedirectResponse
    {
        if (! $this->isFromABot()) {
            $values = [];

            foreach ($this->validated() as $name => $value) {
                $values[(string) $name] = is_string($value) ? $value : null;
            }

            SubmitLeadForm::fromValues($this->form, $values);
        }

        if ($this->expectsJson() && $this->header('X-Inertia') === null) {
            return new JsonResponse(['message' => $this->form->thankYou()], 201);
        }

        return to_route('lead-forms.thanks', $this->form->getToken()->toString());
    }

    /**
     * A form sent with errors goes back to the form's own page, even when it
     * was sent from the team's website.
     */
    protected function getRedirectUrl(): string
    {
        return route('lead-forms.show', (string) $this->route('token'));
    }

    protected function prepareForValidation(): void
    {
        $values = [];

        foreach (LeadFormFieldEnum::cases() as $field) {
            $value = $this->input($field->value);
            $values[$field->value] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        // People type "example.com"; a lead keeps a full address.
        $website = $values[LeadFormFieldEnum::Website->value] ?? null;

        if ($website !== null && preg_match('#^[a-z][a-z0-9+.-]*://#i', $website) !== 1) {
            $values[LeadFormFieldEnum::Website->value] = 'https://'.$website;
        }

        $this->merge($values);
    }

    private function isFromABot(): bool
    {
        $bait = $this->input(self::HONEYPOT);

        return is_string($bait) && trim($bait) !== '';
    }

    /**
     * @param  array<int, mixed>  $rules
     * @return list<mixed>
     */
    private static function withoutNullable(array $rules): array
    {
        return array_values(array_filter($rules, fn (mixed $rule): bool => $rule !== 'nullable'));
    }

    /**
     * A field's rules, as when a lead is added by hand.
     *
     * @return array<int, mixed>
     */
    private function rulesFor(LeadFormFieldEnum $field): array
    {
        return match ($field) {
            LeadFormFieldEnum::FirstName => FirstName::getValidationRulesForCreate($this),
            LeadFormFieldEnum::LastName => LastName::getValidationRulesForCreate($this),
            LeadFormFieldEnum::Email => Email::getValidationRulesForCreate($this),
            LeadFormFieldEnum::Phone => Phone::getValidationRulesForCreate($this),
            LeadFormFieldEnum::Organization => Organization::getValidationRulesForCreate($this),
            LeadFormFieldEnum::Website => Website::getValidationRulesForCreate($this),
            LeadFormFieldEnum::Message => ['nullable', 'string', 'max:5000'],
        };
    }
}
