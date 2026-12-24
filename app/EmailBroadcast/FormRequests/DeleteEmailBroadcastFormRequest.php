<?php

declare(strict_types=1);

namespace App\EmailBroadcast\FormRequests;

use App\EmailBroadcast\Actions\DeleteEmailBroadcast;
use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastReadiness;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Deletes a broadcast, with the record of who it went to and who opened
 * it. One that is going out is cancelled first. Owners and admins only.
 */
final class DeleteEmailBroadcastFormRequest extends FormRequest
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
        if ($this->broadcast->getStatus()->toEnum() === EmailBroadcastStatusEnum::Sending) {
            throw ValidationException::withMessages([EmailBroadcastReadiness::GENERAL => __('This broadcast is going out. Cancel it before deleting it.')]);
        }

        DeleteEmailBroadcast::fromEmailBroadcast($this->broadcast);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Broadcast deleted.')]);

        return to_route('broadcasts.index');
    }
}
