<?php

declare(strict_types=1);

namespace App\EmailSequence\FormRequests;

use App\EmailSequence\Actions\DeleteEmailSequence;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequenceReadiness;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Deletes a sequence, with its emails and the record of who went through
 * it and what they opened. One that is on is paused first. Owners and
 * admins only.
 */
final class DeleteEmailSequenceFormRequest extends FormRequest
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
        return [];
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        if ($this->sequence->getStatus()->toEnum() === EmailSequenceStatusEnum::Active) {
            throw ValidationException::withMessages([EmailSequenceReadiness::GENERAL => __('This sequence is on. Pause it before deleting it.')]);
        }

        DeleteEmailSequence::fromEmailSequence($this->sequence);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sequence deleted.')]);

        return to_route('sequences.index');
    }
}
