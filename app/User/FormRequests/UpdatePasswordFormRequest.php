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
     * A first password takes no current one, so they confirm it's them with
     * an emailed code first: otherwise a browser left signed in could be
     * given a password by whoever is at it.
     */
    public function process(): RedirectResponse
    {
        if ($this->user()?->hasPassword() === false && ! RecentConfirmation::has($this)) {
            return RecentConfirmation::ask();
        }

        $user = UpdateUserPassword::fromUser(
            User::fromEloquentModel($this->user())
                ->setPassword($this->string(Password::getNameForValidation())->toString()),
        );

        RecordActivity::for(type: ActivityTypeEnum::PasswordChanged, userId: $user->getId()->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __("Password changed. You're still signed in here.")]);

        return back();
    }
}
