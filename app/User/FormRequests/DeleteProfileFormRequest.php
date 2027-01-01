<?php

declare(strict_types=1);

namespace App\User\FormRequests;

use App\User\Actions\DeleteUser;
use App\User\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Throwable;

/**
 * Deletes the account of whoever is signed in. Its route lets through only
 * someone who just confirmed it's them, so there is nothing to fill in.
 */
final class DeleteProfileFormRequest extends FormRequest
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

        // Anything that must happen to their teams first, such as cancelling
        // a subscription, runs while they are still signed in, so a failure
        // leaves them here and tells them.
        try {
            DeleteUser::prepareTeamsOwnedBy($user);
        } catch (Throwable $exception) {
            report($exception);

            Inertia::flash('toast', ['type' => 'error', 'message' => __('Your account could not be deleted just now, so nothing was removed. Try again in a moment.')]);

            return back();
        }

        Auth::logout();

        DeleteUser::fromUser($user);

        $this->session()->invalidate();
        $this->session()->regenerateToken();

        return redirect('/');
    }
}
