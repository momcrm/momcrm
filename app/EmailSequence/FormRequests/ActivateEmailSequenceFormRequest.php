<?php

declare(strict_types=1);

namespace App\EmailSequence\FormRequests;

use App\EmailBroadcast\MarketingSender;
use App\EmailSequence\Actions\ActivateEmailSequence;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequenceReadiness;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Turns a sequence on, for the first time or after a pause. It needs a
 * segment, at least one email and the team's postal address, and whoever
 * turns it on confirms that the segment agreed to be emailed. Owners and
 * admins only.
 */
final class ActivateEmailSequenceFormRequest extends FormRequest
{
    public EmailSequence $sequence;

    public function __construct()
    {
        parent::__construct();

        $this->sequence = EmailSequence::new();
    }

    /**
     * @throws CouldNotFindEmailSequence
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        $this->sequence = EmailSequenceAccess::sequence($this);
        EmailSequenceAccess::authorizeManaging($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return MarketingSender::consentRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return MarketingSender::consentMessages();
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        EmailSequenceReadiness::assertCanTurnOn($this->sequence);

        ActivateEmailSequence::fromEmailSequence($this->sequence);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The sequence is on.')]);

        return back();
    }
}
