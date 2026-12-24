<?php

declare(strict_types=1);

namespace App\EmailBroadcast\FormRequests;

use App\EmailBroadcast\Actions\CancelEmailBroadcast;
use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Stops a broadcast: a scheduled one goes back to being a draft, one that
 * is going out stops where it is. Owners and admins only.
 */
final class CancelEmailBroadcastFormRequest extends FormRequest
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

    public function process(): RedirectResponse
    {
        $was = $this->broadcast->getStatus()->toEnum();
        $now = CancelEmailBroadcast::fromEmailBroadcast($this->broadcast)->getStatus()->toEnum();

        if ($was !== $now) {
            Inertia::flash('toast', ['type' => 'success', 'message' => $now === EmailBroadcastStatusEnum::Draft
                ? __('The broadcast is a draft again.')
                : __('The broadcast was stopped. The emails already sent cannot be taken back.')]);
        }

        return back();
    }
}
