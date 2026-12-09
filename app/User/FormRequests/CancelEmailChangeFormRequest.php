<?php

declare(strict_types=1);

namespace App\User\FormRequests;

use App\User\Actions\UpdateUser;
use App\User\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Drops the address someone asked to change their email to, before it was
 * confirmed. Their email stays what it is.
 */
final class CancelEmailChangeFormRequest extends FormRequest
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
        UpdateUser::fromUser(User::fromEloquentModel($this->user())->setPendingEmail(null));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your email address stays as it is.')]);

        return to_route('profile.edit');
    }
}
