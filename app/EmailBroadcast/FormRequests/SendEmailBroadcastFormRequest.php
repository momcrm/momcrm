<?php

declare(strict_types=1);

namespace App\EmailBroadcast\FormRequests;

use App\EmailBroadcast\Actions\StartEmailBroadcast;
use App\EmailBroadcast\Actions\UpdateEmailBroadcast;
use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastReadiness;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use App\EmailBroadcast\MarketingSender;
use App\EmailBroadcast\Properties\ScheduledAt;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Sends a draft to its segment: at once, or at `scheduled_at` when a time
 * to come is given. It must have a subject, a body and a segment, and to
 * go at once someone in the segment who can be emailed. The team must have
 * a postal address, and whoever sends confirms that the segment agreed to
 * be emailed. Owners and admins only.
 */
final class SendEmailBroadcastFormRequest extends FormRequest
{
    public EmailBroadcast $broadcast;

    public function __construct()
    {
        parent::__construct();

        $this->broadcast = EmailBroadcast::new();
    }

    /**
     * @throws CouldNotFindEmailBroadcast
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        $this->broadcast = EmailBroadcastAccess::broadcast($this);
        EmailBroadcastAccess::authorizeManaging($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ScheduledAt::getNameForValidation() => ['nullable', 'date', 'after:now'],
            ...MarketingSender::consentRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ScheduledAt::getNameForValidation().'.*' => __('Pick a time that is still to come.'),
            ...MarketingSender::consentMessages(),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        $at = $this->date(ScheduledAt::getNameForValidation());

        EmailBroadcastReadiness::assertCanSend($this->broadcast, now: $at === null);

        if ($at === null) {
            $started = StartEmailBroadcast::fromEmailBroadcast($this->broadcast);

            Inertia::flash('toast', ['type' => 'success', 'message' => $started->getStatus()->toEnum() === EmailBroadcastStatusEnum::Sending
                ? __('The broadcast is going out.')
                : __('Nobody was left to send it to.')]);

            return back();
        }

        UpdateEmailBroadcast::fromEmailBroadcast(
            $this->broadcast->setStatus(EmailBroadcastStatusEnum::Scheduled)->setScheduledAt(CarbonImmutable::instance($at)->utc()),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The broadcast is scheduled.')]);

        return back();
    }
}
