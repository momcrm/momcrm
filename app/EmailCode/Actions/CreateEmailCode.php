<?php

declare(strict_types=1);

namespace App\EmailCode\Actions;

use App\EmailCode\EmailCode;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\Notifications\EmailCodeNotification;
use App\EmailCode\Properties\ConsumedAt;
use App\EmailCode\Properties\Email;
use App\EmailCode\Properties\Id;
use App\EmailCode\Properties\Purpose;
use App\EmailCode\Properties\Requester;
use App\Team\Team;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Emails a new 6-digit code to an address. Earlier unused codes the same
 * browser asked for, for the same address and purpose, stop working, so only
 * its latest email counts. Codes other browsers asked for are left alone: a
 * stranger asking for a code can't take away the one someone is about to type.
 *
 * An address is only sent so many codes an hour, whoever asks, which bounds
 * how many guesses anyone gets at the codes sent to it.
 */
final readonly class CreateEmailCode
{
    public const int MINUTES_VALID = 10;

    public const int MAX_PER_HOUR = 10;

    public function __construct(
        private string $email,
        private EmailCodePurposeEnum $purpose,
        private string $requester,
        private ?Team $sender = null,
    ) {}

    /**
     * @throws ThrottleRequestsException when the address was sent too many codes this hour
     */
    public function __invoke(): void
    {
        $limiterKey = 'email-code|'.hash('sha256', $this->email);

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PER_HOUR)) {
            throw new ThrottleRequestsException(__('Too many codes were sent to this address. Try again in :minutes minutes.', [
                'minutes' => (int) ceil(RateLimiter::availableIn($limiterKey) / 60),
            ]));
        }

        RateLimiter::hit($limiterKey, 3600);

        EmailCodeEloquentModel::query()
            ->where(Email::getDatabaseTableColumnName(), $this->email)
            ->where(Purpose::getDatabaseTableColumnName(), $this->purpose->value)
            ->where(Requester::getDatabaseTableColumnName(), $this->requester)
            ->whereNull(ConsumedAt::getDatabaseTableColumnName())
            ->update([ConsumedAt::getDatabaseTableColumnName() => CarbonImmutable::now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $emailCode = EmailCode::new()
            ->setId(Id::generate())
            ->setEmail($this->email)
            ->setPurpose($this->purpose)
            ->setRequester($this->requester)
            ->setCodeHash(VerifyEmailCode::hash($code))
            ->setAttempts(0)
            ->setExpiresAt(CarbonImmutable::now()->addMinutes(self::MINUTES_VALID));

        EmailCodeEloquentModel::query()->create($emailCode->forDatabaseCreate());

        Notification::route('mail', $this->email)->notify(new EmailCodeNotification(
            code: $code,
            purpose: $this->purpose,
            teamName: $this->sender?->getName()->toString(),
            teamLogoUrl: $this->sender?->getLogoUrl(),
        ));
    }

    /**
     * @param  string  $requester  the browser asking, from EmailCodeRequester
     * @param  ?Team  $sender  the team whose portal the code signs in to; null for MomCRM itself
     *
     * @throws ThrottleRequestsException
     */
    public static function send(string $email, EmailCodePurposeEnum $purpose, string $requester, ?Team $sender = null): void
    {
        new self(mb_strtolower($email), $purpose, $requester, $sender)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
