<?php

declare(strict_types=1);

namespace App\Activity\Actions;

use App\Activity\ActivityTypeEnum;
use App\EmailCode\EmailCodeCheckEnum;
use App\User\Properties\Email;
use App\User\Properties\Id;
use App\User\UserEloquentModel;

/**
 * Records a sign-in that did not get through against the account it was
 * for. An address with no account has nowhere to record it.
 */
final class RecordFailedSignIn
{
    /**
     * A sign-in code that was wrong, or that ran out of tries. A code that
     * merely expired is not an attempt on the account.
     */
    public static function withEmailCode(string $email, EmailCodeCheckEnum $result): void
    {
        $type = match ($result) {
            EmailCodeCheckEnum::Invalid => ActivityTypeEnum::SignInFailed,
            EmailCodeCheckEnum::TooManyAttempts => ActivityTypeEnum::SignInLockedOut,
            EmailCodeCheckEnum::Expired, EmailCodeCheckEnum::Valid => null,
        };

        $userId = $type === null ? null : UserEloquentModel::query()
            ->where(Email::getDatabaseTableColumnName(), mb_strtolower($email))
            ->value(Id::getDatabaseTableColumnName());

        if ($type !== null && is_string($userId)) {
            RecordActivity::for(type: $type, userId: $userId, details: ['method' => 'email_code']);
        }
    }
}
