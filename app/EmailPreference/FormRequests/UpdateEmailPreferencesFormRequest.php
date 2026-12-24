<?php

declare(strict_types=1);

namespace App\EmailPreference\FormRequests;

use App\EmailPreference\Actions\SaveEmailPreference;
use App\EmailPreference\EmailPreference;
use App\EmailPreference\EmailPreferencePage;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\EmailPreference\EmailPreferenceStatusEnum;
use App\EmailPreference\Exceptions\CouldNotFindEmailPreference;
use App\EmailPreference\Properties\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

/**
 * Someone unsubscribes from a team's marketing emails, or subscribes again,
 * from their own link. Whoever has the link may: it is the person's own.
 */
final class UpdateEmailPreferencesFormRequest extends FormRequest
{
    public EmailPreference $preference;

    public function __construct()
    {
        parent::__construct();

        $this->preference = EmailPreference::new();
    }

    /**
     * @throws CouldNotFindEmailPreference
     */
    public function authorize(): bool
    {
        $this->preference = EmailPreferencePage::preference((string) $this->route('token'));

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Status::getNameForValidation() => ['required', Rule::enum(EmailPreferenceStatusEnum::class)],
        ];
    }

    public function process(): RedirectResponse
    {
        $status = EmailPreferenceStatusEnum::from($this->string(Status::getNameForValidation())->toString());

        if ($this->preference->getStatus()->toNullableEnum() !== $status) {
            SaveEmailPreference::fromEmailPreference($this->preference->markAs($status, EmailPreferenceSourceEnum::Person));
        }

        return to_route('email-preferences.show', (string) $this->route('token'));
    }
}
