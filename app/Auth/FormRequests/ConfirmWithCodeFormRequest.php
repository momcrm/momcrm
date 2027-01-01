<?php

declare(strict_types=1);

namespace App\Auth\FormRequests;

use App\Auth\ConfirmationMethods;
use App\Auth\RecentConfirmation;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeCheckEnum;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\EmailCodeRequester;
use App\User\UserEloquentModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Confirms it's you with an emailed code, for accounts without two-factor
 * authentication (see ConfirmationMethods).
 */
final class ConfirmWithCodeFormRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => __('Enter the 6-digit code from the email.'),
            'code.digits' => __('Enter the 6-digit code from the email.'),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function process(): JsonResponse|RedirectResponse
    {
        /** @var UserEloquentModel $user */
        $user = $this->user();

        if (! ConfirmationMethods::for($user)->acceptsEmailedCode) {
            throw ValidationException::withMessages(['code' => __("Use your authenticator app or a passkey to confirm it's you.")]);
        }

        $result = VerifyEmailCode::check($user->email, EmailCodePurposeEnum::Confirm, $this->string('code')->toString(), EmailCodeRequester::for($this));

        if ($result !== EmailCodeCheckEnum::Valid) {
            throw ValidationException::withMessages(['code' => $result->message()]);
        }

        RecentConfirmation::record($this);

        return $this->expectsJson()
            ? new JsonResponse(['confirmed' => true])
            : redirect()->intended(route('dashboard'));
    }
}
