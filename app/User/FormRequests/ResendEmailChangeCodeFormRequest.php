<?php

declare(strict_types=1);

namespace App\User\FormRequests;

use App\EmailCode\EmailCodeRequester;
use App\User\Actions\RequestEmailChange;
use App\User\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Emails a new code to the address someone asked to change their email to.
 */
final class ResendEmailChangeCodeFormRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function process(): RedirectResponse
    {
        $user = User::fromEloquentModel($this->user());

        if ($user->getPendingEmail()->isNotNull()) {
            RequestEmailChange::for($user, $user->getPendingEmail()->toString(), EmailCodeRequester::for($this));

            Inertia::flash('toast', ['type' => 'success', 'message' => __('We emailed a new code to :email.', ['email' => $user->getPendingEmail()->toString()])]);
        }

        return to_route('profile.edit');
    }
}
