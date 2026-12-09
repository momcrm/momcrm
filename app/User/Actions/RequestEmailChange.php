<?php

declare(strict_types=1);

namespace App\User\Actions;

use App\EmailCode\Actions\CreateEmailCode;
use App\EmailCode\EmailCodePurposeEnum;
use App\User\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Starts changing someone's email address: keeps the new address aside and
 * emails it a code. Their email stays what it was until they enter the code,
 * so nobody holds an address they have not proven is theirs.
 */
final readonly class RequestEmailChange
{
    /**
     * How many codes one account may have sent to new addresses in an hour,
     * so it can't be used to email strangers.
     */
    public const int MAX_PER_HOUR = 6;

    public function __construct(
        private User $user,
        private string $email,
        private string $requester,
    ) {}

    /**
     * @throws ThrottleRequestsException when they asked too often this hour
     */
    public function __invoke(): User
    {
        $limiterKey = 'email-change|'.$this->user->getId()->toString();

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PER_HOUR)) {
            throw new ThrottleRequestsException(__('You asked to change your email address too many times. Try again in :minutes minutes.', [
                'minutes' => (int) ceil(RateLimiter::availableIn($limiterKey) / 60),
            ]));
        }

        RateLimiter::hit($limiterKey, 3600);

        $user = UpdateUser::fromUser($this->user->setPendingEmail($this->email));

        CreateEmailCode::send($this->email, EmailCodePurposeEnum::ChangeEmail, $this->requester);

        return $user;
    }

    /**
     * @param  string  $requester  the browser asking, from EmailCodeRequester
     */
    public static function for(User $user, string $email, string $requester): User
    {
        return new self($user, mb_strtolower($email), $requester)->handle();
    }

    public function handle(): User
    {
        return $this->__invoke();
    }

    public function execute(): User
    {
        return $this->__invoke();
    }
}
