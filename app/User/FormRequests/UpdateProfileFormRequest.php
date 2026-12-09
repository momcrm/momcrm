<?php

declare(strict_types=1);

namespace App\User\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Auth\RecentConfirmation;
use App\EmailCode\EmailCodeRequester;
use App\Shared\Types;
use App\User\Actions\RequestEmailChange;
use App\User\Actions\UpdateUser;
use App\User\Properties\Email;
use App\User\Properties\FirstName;
use App\User\Properties\JobTitle;
use App\User\Properties\LastName;
use App\User\Properties\Name;
use App\User\Properties\Timezone;
use App\User\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Inertia\Inertia;

final class UpdateProfileFormRequest extends FormRequest
{
    /**
     * The address someone typed before they were sent to confirm it's them,
     * so the form has it when they come back.
     */
    public const string REQUESTED_EMAIL = 'profile.requested_email';

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        return [
            FirstName::getNameForValidation() => FirstName::getValidationRulesForUpdate($this),
            LastName::getNameForValidation() => LastName::getValidationRulesForUpdate($this),
            Email::getNameForValidation() => Email::getValidationRulesForUpdate($this),
            JobTitle::getNameForValidation() => JobTitle::getValidationRulesForUpdate($this),
            Timezone::getNameForValidation() => Timezone::getValidationRulesForUpdate($this),
        ];
    }

    /**
     * Saves the profile. A new email address is not saved with it: it is kept
     * aside and emailed a code, and becomes their email once they enter it.
     * They confirm it's them first, so a browser left signed in can't be used
     * to move the account to another address.
     */
    public function process(): RedirectResponse
    {
        $user = User::fromEloquentModel($this->user());
        $requestedEmail = $this->string(Email::getNameForValidation())->toString();
        $wantsNewEmail = $requestedEmail !== $user->getEmail()->toString();
        $previousName = $user->getName()->toString();
        $previousJobTitle = $user->getJobTitle()->toNullableString();
        $previousTimezone = $user->getTimezone()->toNullableString();

        $user->setPropertyIfExists(Types::stringKeyed(Arr::except($this->validated(), [Email::getNameForValidation()])))->setFirstAndLastName(
            $this->string(FirstName::getNameForValidation())->toString(),
            $this->string(LastName::getNameForValidation())->toString(),
        );

        UpdateUser::fromUser($user);

        $changedFields = array_keys(array_filter([
            Name::getName() => $user->getName()->toString() !== $previousName,
            JobTitle::getName() => $user->getJobTitle()->toNullableString() !== $previousJobTitle,
            Timezone::getName() => $user->getTimezone()->toNullableString() !== $previousTimezone,
        ]));

        if ($changedFields !== []) {
            RecordActivity::for(
                type: ActivityTypeEnum::ProfileUpdated,
                userId: $user->getId()->toString(),
                details: ['fields' => $changedFields],
            );
        }

        if (! $wantsNewEmail) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile saved.')]);

            return to_route('profile.edit');
        }

        if (! RecentConfirmation::has($this)) {
            $this->session()->put(self::REQUESTED_EMAIL, $requestedEmail);

            Inertia::flash('toast', ['type' => 'info', 'message' => __("Confirm it's you, then save your new email address.")]);

            return RecentConfirmation::ask();
        }

        RequestEmailChange::for($user, $requestedEmail, EmailCodeRequester::for($this));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('We emailed a code to :email. Enter it to make that your email address.', ['email' => $requestedEmail])]);

        return to_route('profile.edit');
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input(Email::getNameForValidation());

        foreach ([JobTitle::getNameForValidation(), Timezone::getNameForValidation()] as $optional) {
            if ($this->has($optional)) {
                $this->merge([$optional => $this->filled($optional) ? trim($this->string($optional)->toString()) : null]);
            }
        }

        if (config('fortify.lowercase_usernames') && is_string($email)) {
            $this->merge([Email::getNameForValidation() => Str::lower($email)]);
        }
    }
}
