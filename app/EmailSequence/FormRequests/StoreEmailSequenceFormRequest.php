<?php

declare(strict_types=1);

namespace App\EmailSequence\FormRequests;

use App\EmailSequence\Actions\CreateEmailSequence;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequenceStatusEnum;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Starts a sequence as a draft with no emails yet, and opens it to be
 * written. Answers to its emails go to whoever starts it until they say
 * otherwise. Owners and admins only.
 */
final class StoreEmailSequenceFormRequest extends FormRequest
{
    /**
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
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
        $sequence = CreateEmailSequence::fromEmailSequence(
            EmailSequence::new()
                ->setTeamId($this->user()?->current_team_id)
                ->setName(__('Untitled sequence'))
                ->setStatus(EmailSequenceStatusEnum::Draft)
                ->setReplyTo($this->user()?->email)
                ->setCreatedBy($this->user()?->id),
        );

        return to_route('sequences.show', $sequence->getId()->toString());
    }
}
