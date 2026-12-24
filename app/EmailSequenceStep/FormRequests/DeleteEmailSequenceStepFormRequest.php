<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\FormRequests;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequenceReadiness;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use App\EmailSequenceSend\Actions\FindEmailSequenceSend;
use App\EmailSequenceStep\Actions\DeleteEmailSequenceStep;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStep;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Takes an email out of a sequence. Only one that has gone to nobody can
 * be taken out, as people are kept by how many emails they have had; and
 * a sequence that is on keeps at least one. Owners and admins only.
 */
final class DeleteEmailSequenceStepFormRequest extends FormRequest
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
        if (FindEmailSequenceSend::existsForStep($this->step->getId()->toString())) {
            throw ValidationException::withMessages([EmailSequenceReadiness::GENERAL => __('People have already reached this email, so it stays. You can still change it.')]);
        }

        if (FindEmailSequenceStep::isDependedOn($this->step->getId()->toString())) {
            throw ValidationException::withMessages([EmailSequenceReadiness::GENERAL => __('A later email is only sent depending on this one. Change that email first.')]);
        }

        if ($this->sequence->getStatus()->toEnum() === EmailSequenceStatusEnum::Active && FindEmailSequenceStep::countForSequence($this->sequence->getId()->toString()) === 1) {
            throw ValidationException::withMessages([EmailSequenceReadiness::GENERAL => __('A sequence that is on needs at least one email. Pause it first.')]);
        }

        DeleteEmailSequenceStep::fromEmailSequenceStep($this->step);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Email removed.')]);

        return back();
    }
}
