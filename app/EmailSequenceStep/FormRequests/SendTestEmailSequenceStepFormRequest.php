<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\FormRequests;

use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailBroadcast\EmailBroadcastEmail;
use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailBroadcast\Mail\MarketingMailer;
use App\EmailBroadcast\Ses\SesTenant;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequenceReadiness;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use App\EmailSequenceStep\EmailSequenceStep;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Emails one step of a sequence to whoever asks, so they see it in their
 * own mail program. Its merge fields hold a made-up person's details, its
 * subject says it is a test, and nothing in it is tracked. Owners and
 * admins only.
 */
final class SendTestEmailSequenceStepFormRequest extends FormRequest
{
    public EmailSequence $sequence;

    public EmailSequenceStep $step;

    public function __construct()
    {
        parent::__construct();

        $this->sequence = EmailSequence::new();
        $this->step = EmailSequenceStep::new();
    }

    /**
     * @throws CouldNotFindEmailSequence
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        $this->sequence = EmailSequenceAccess::sequence($this);
        EmailSequenceAccess::authorizeManaging($this);
        $this->step = EmailSequenceAccess::step($this, $this->sequence);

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
        EmailSequenceReadiness::assertEnabled();

        $to = (string) $this->user()?->email;
        $team = EmailBroadcastAccess::team($this);
        $email = EmailBroadcastContent::of(
            $this->step->getSubject()->toString(),
            $this->step->getBody()->toString(),
            $team,
            EmailBroadcastContent::samplePerson($to),
            route('sequences.show', $this->sequence->getId()->toString()),
        );

        if (! SesTenant::canSend($team->getId()->toString())) {
            throw ValidationException::withMessages(['email' => __('Amazon SES is not taking marketing emails from your team right now. Try again in a few minutes.')]);
        }

        MarketingMailer::get()->to($to)->send(new EmailBroadcastMail(
            email: new EmailBroadcastEmail(__('[Test] :subject', ['subject' => $email->subject]), $email->html, $email->text),
            sender: $team->getName()->toString(),
            teamId: $team->getId()->toString(),
            replyToAddress: $this->sequence->getReplyTo()->toNullableString(),
        ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A test is on its way to :email.', ['email' => $to])]);

        return back();
    }
}
