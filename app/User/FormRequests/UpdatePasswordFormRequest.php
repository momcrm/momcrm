<?php

declare(strict_types=1);

namespace App\User\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Auth\RecentConfirmation;
use App\User\Actions\UpdateUserPassword;
use App\User\Properties\CurrentPassword;
use App\User\Properties\Password;
use App\User\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

final class UpdatePasswordFormRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Someone without a password yet (they sign in with codes) sets one without a current password.
        return [
            ...($this->user()?->hasPassword() === false ? [] : [
                CurrentPassword::getNameForValidation() => CurrentPassword::getValidationRulesForCreate($this),
            ]),
            Password::getNameForValidation() => Password::getValidationRulesForCreate($this),
        ];
    }

    /**
     * They confirm it's them first. A first password takes no current one, and
     * knowing the current one proves little if it was stolen: a new password
     * signs every other browser out, its owner's among them.
     */
    public function process(): RedirectResponse
    {
        if (! RecentConfirmation::has($this)) {
            return RecentConfirmation::ask();
        }

        $hadPassword = $this->user()?->hasPassword() === true;
        $password = $this->string(Password::getNameForValidation())->toString();
        $user = UpdateUserPassword::fromUser(User::fromEloquentModel($this->user())->setPassword($password));

        // Other browsers are signed out by the password they remember no
        // longer matching. This one has to learn the new one to stay. Browsers
        // signed in before a first password remember none, so they stay too.
        $this->user()?->refresh();
        Auth::guard('web')->logoutOtherDevices($password);

        RecordActivity::for(type: ActivityTypeEnum::PasswordChanged, userId: $user->getId()->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => $hadPassword ? __('Password changed. Other browsers are signed out.') : __('Password set.')]);

        return back();
    }
}
