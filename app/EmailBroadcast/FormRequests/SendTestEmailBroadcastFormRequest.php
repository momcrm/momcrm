<?php

declare(strict_types=1);

namespace App\EmailBroadcast\FormRequests;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailBroadcast\EmailBroadcastEmail;
use App\EmailBroadcast\EmailBroadcastReadiness;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailBroadcast\Mail\MarketingMailer;
use App\EmailBroadcast\Ses\SesTenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Emails a draft as it is saved to whoever asks, so they see it in their
 * own mail program before it goes to anyone. Its merge fields hold a
 * made-up person's details, its subject says it is a test, and nothing in
 * it is tracked. Owners and admins only.
 */
final class SendTestEmailBroadcastFormRequest extends FormRequest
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
        return [];
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        EmailBroadcastReadiness::assertWritten($this->broadcast);

        $to = (string) $this->user()?->email;
        $team = EmailBroadcastAccess::team($this);
        $email = EmailBroadcastContent::for($this->broadcast, $team, EmailBroadcastContent::samplePerson($to), route('broadcasts.show', $this->broadcast->getId()->toString()));

        if (! SesTenant::canSend($team->getId()->toString())) {
            throw ValidationException::withMessages(['broadcast' => __('Amazon SES is not taking marketing emails from your team right now. Try again in a few minutes.')]);
        }

        MarketingMailer::get()->to($to)->send(new EmailBroadcastMail(
            email: new EmailBroadcastEmail(__('[Test] :subject', ['subject' => $email->subject]), $email->html, $email->text),
            sender: $team->getName()->toString(),
            teamId: $team->getId()->toString(),
            replyToAddress: $this->broadcast->getReplyTo()->toNullableString(),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A test is on its way to :email.', ['email' => $to])]);

        return back();
    }
}
