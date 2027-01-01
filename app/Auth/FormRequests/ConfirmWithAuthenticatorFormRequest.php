<?php

declare(strict_types=1);

namespace App\Auth\FormRequests;

use App\Auth\RecentConfirmation;
use App\Shared\Types;
use App\User\UserEloquentModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/**
 * Confirms it's you with a code from your authenticator app, or one of your
 * recovery codes, which is then used up.
 */
final class ConfirmWithAuthenticatorFormRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required_without:recovery_code', 'nullable', 'string', 'digits:6'],
            'recovery_code' => ['required_without:code', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required_without' => __('Enter the 6-digit code from your authenticator app.'),
            'code.digits' => __('Enter the 6-digit code from your authenticator app.'),
            'recovery_code.required_without' => __('Enter one of your recovery codes.'),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function process(): JsonResponse|RedirectResponse
    {
        /** @var UserEloquentModel $user */
        $user = $this->user();

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            throw ValidationException::withMessages(['code' => __("Two-factor authentication isn't on for your account.")]);
        }

        if ($this->filled('recovery_code')) {
            $this->useRecoveryCode($user);
        } else {
            $this->checkCode($user);
        }

        RecentConfirmation::record($this);

        return $this->expectsJson()
            ? new JsonResponse(['confirmed' => true])
            : redirect()->intended(route('dashboard'));
    }

    /**
     * @throws ValidationException
     */
    private function checkCode(UserEloquentModel $user): void
    {
        $secret = Types::string(Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret));

        if (! app(TwoFactorAuthenticationProvider::class)->verify($secret, $this->string('code')->toString())) {
            throw ValidationException::withMessages(['code' => __('That code is not right. Try the one your app shows now.')]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function useRecoveryCode(UserEloquentModel $user): void
    {
        $typed = $this->string('recovery_code')->trim()->toString();

        foreach ($user->recoveryCodes() as $recoveryCode) {
            if (is_string($recoveryCode) && hash_equals($recoveryCode, $typed)) {
                $user->replaceRecoveryCode($recoveryCode);

                return;
            }
        }

        throw ValidationException::withMessages(['recovery_code' => __('That recovery code is not right, or was used already.')]);
    }
}
