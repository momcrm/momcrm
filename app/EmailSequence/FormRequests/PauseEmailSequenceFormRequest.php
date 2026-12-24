<?php

declare(strict_types=1);

namespace App\EmailSequence\FormRequests;

use App\EmailSequence\Actions\PauseEmailSequence;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Pauses a sequence that is on: nobody joins and nothing is sent until it
 * is turned on again. Owners and admins only.
 */
final class PauseEmailSequenceFormRequest extends FormRequest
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

    public function process(): RedirectResponse
    {
        if (PauseEmailSequence::fromEmailSequence($this->sequence)->getStatus()->toEnum() === EmailSequenceStatusEnum::Paused) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('The sequence is paused. Everyone stays where they are.')]);
        }

        return back();
    }
}
