<?php

declare(strict_types=1);

namespace App\EmailCode\Actions;

use App\EmailCode\EmailCodeCheckEnum;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\Properties\Attempts;
use App\EmailCode\Properties\ConsumedAt;
use App\EmailCode\Properties\Email;
use App\EmailCode\Properties\Purpose;
use App\EmailCode\Properties\Requester;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Config;

/**
 * Checks a typed code against the latest one the same browser had emailed to
 * the address. A right code works once; five wrong tries use the code up.
 */
final readonly class VerifyEmailCode
{
    public const int MAX_ATTEMPTS = 5;

    public function __construct(
        private string $email,
        private EmailCodePurposeEnum $purpose,
        private string $code,
        private string $requester,
    ) {}

    public function __invoke(): EmailCodeCheckEnum
    {
        $emailCode = EmailCodeEloquentModel::query()
            ->where(Email::getDatabaseTableColumnName(), $this->email)
            ->where(Purpose::getDatabaseTableColumnName(), $this->purpose->value)
            ->where(Requester::getDatabaseTableColumnName(), $this->requester)
            ->whereNull(ConsumedAt::getDatabaseTableColumnName())
            ->latest()
            ->first();

        if ($emailCode === null || $emailCode->expires_at?->isPast() !== false) {
            return EmailCodeCheckEnum::Expired;
        }

        // Counts the try in the database before looking at the code, so tries
        // sent at the same moment can't all slip in under the limit.
        $counted = EmailCodeEloquentModel::query()
            ->whereKey($emailCode->id)
            ->where(Attempts::getDatabaseTableColumnName(), '<', self::MAX_ATTEMPTS)
            ->increment(Attempts::getDatabaseTableColumnName());

        if ($counted === 0) {
            return EmailCodeCheckEnum::TooManyAttempts;
        }

        if (! hash_equals($emailCode->code_hash, self::hash($this->code))) {
            return $emailCode->attempts + 1 >= self::MAX_ATTEMPTS ? EmailCodeCheckEnum::TooManyAttempts : EmailCodeCheckEnum::Invalid;
        }

        $consumed = EmailCodeEloquentModel::query()
            ->whereKey($emailCode->id)
            ->whereNull(ConsumedAt::getDatabaseTableColumnName())
            ->update([ConsumedAt::getDatabaseTableColumnName() => CarbonImmutable::now()]);

        return $consumed === 1 ? EmailCodeCheckEnum::Valid : EmailCodeCheckEnum::Expired;
    }

    /**
     * @param  string  $requester  the browser typing the code, from EmailCodeRequester
     */
    public static function check(string $email, EmailCodePurposeEnum $purpose, string $code, string $requester): EmailCodeCheckEnum
    {
        return new self(mb_strtolower($email), $purpose, trim($code), $requester)->handle();
    }

    public function handle(): EmailCodeCheckEnum
    {
        return $this->__invoke();
    }

    public function execute(): EmailCodeCheckEnum
    {
        return $this->__invoke();
    }

    /**
     * Codes are stored hashed with the app key, so a database leak does not reveal them.
     */
    public static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, Config::string('app.key'));
    }
}
