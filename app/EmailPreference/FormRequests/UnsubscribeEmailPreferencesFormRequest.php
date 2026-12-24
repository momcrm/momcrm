<?php

declare(strict_types=1);

namespace App\EmailPreference\FormRequests;

use App\EmailPreference\Actions\SaveEmailPreference;
use App\EmailPreference\EmailPreference;
use App\EmailPreference\EmailPreferencePage;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\EmailPreference\EmailPreferenceStatusEnum;
use App\EmailPreference\Exceptions\CouldNotFindEmailPreference;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Response;

/**
 * A mail program unsubscribes someone because they pressed its own
 * Unsubscribe button on one of a team's marketing emails (RFC 8058). It
 * posts to the address the email named and expects nothing back. It counts
 * as the person's own choice, as only their own email carries the address.
 */
final class UnsubscribeEmailPreferencesFormRequest extends FormRequest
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
        return [];
    }

    public function process(): Response
    {
        if (! $this->preference->isUnsubscribedByPerson()) {
            SaveEmailPreference::fromEmailPreference(
                $this->preference->markAs(EmailPreferenceStatusEnum::Unsubscribed, EmailPreferenceSourceEnum::Person),
            );
        }

        return response()->noContent();
    }
}
