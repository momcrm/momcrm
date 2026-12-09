<?php

declare(strict_types=1);

namespace App\User\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeCheckEnum;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\EmailCodeRequester;
use App\User\Actions\UpdateUser;
use App\User\Notifications\EmailChangedNotification;
use App\User\Properties\Email;
use App\User\User;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Validator;
use Inertia\Inertia;

/**
 * Makes the address someone asked for their email, once they enter the code
 * sent to it. The address they had is told.
 */
final class ConfirmEmailChangeFormRequest extends FormRequest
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
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $pendingEmail = $this->user()?->pending_email;

                if ($pendingEmail === null) {
                    $validator->errors()->add('code', __('There is no new email address waiting to be confirmed.'));

                    return;
                }

                $result = VerifyEmailCode::check($pendingEmail, EmailCodePurposeEnum::ChangeEmail, $this->string('code')->toString(), EmailCodeRequester::for($this));

                if ($result !== EmailCodeCheckEnum::Valid) {
                    $validator->errors()->add('code', $result->message());

                    return;
                }

                if (self::isTaken($pendingEmail)) {
                    $validator->errors()->add('code', __('Another account uses that email address now. Cancel this change and choose another address.'));
                }
            },
        ];
    }

    public function process(): RedirectResponse
    {
        $user = User::fromEloquentModel($this->user());
        $previousEmail = $user->getEmail()->toString();
        $newEmail = $user->getPendingEmail()->toString();

        UpdateUser::fromUser(
            $user->setEmail($newEmail)
                ->setPendingEmail(null)
                ->setEmailVerifiedAt(CarbonImmutable::now()),
        );

        Notification::route('mail', $previousEmail)->notify(new EmailChangedNotification($newEmail));

        RecordActivity::for(
            type: ActivityTypeEnum::ProfileUpdated,
            userId: $user->getId()->toString(),
            details: ['fields' => [Email::getName()]],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your email address is now :email.', ['email' => $newEmail])]);

        return to_route('profile.edit');
    }

    private static function isTaken(string $email): bool
    {
        return UserEloquentModel::query()->where(Email::getDatabaseTableColumnName(), $email)->exists();
    }
}
