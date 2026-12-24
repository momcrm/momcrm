<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\FormRequests;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use App\EmailSequenceMember\Actions\MarkEmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Takes someone out of a sequence: they get no more of its emails, and
 * they do not start again while they stay in its segment. Someone who has
 * finished or was already stopped is left as they are. Owners and admins
 * only.
 */
final class RemoveEmailSequenceMemberFormRequest extends FormRequest
{
    public EmailSequence $sequence;

    public EmailSequenceMember $member;

    public function __construct()
    {
        parent::__construct();

        $this->sequence = EmailSequence::new();
        $this->member = EmailSequenceMember::new();
    }

    /**
     * @throws CouldNotFindEmailSequence
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        $this->sequence = EmailSequenceAccess::sequence($this);
        EmailSequenceAccess::authorizeManaging($this);
        $this->member = EmailSequenceAccess::member($this, $this->sequence);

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
        if (MarkEmailSequenceMember::stopped($this->member, EmailSequenceStopReasonEnum::Removed)) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('They get no more of this sequence.')]);
        }

        return back();
    }
}
