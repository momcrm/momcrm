<?php

declare(strict_types=1);

namespace App\Auth;

use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;

/**
 * The ways someone signed in can confirm it's them. A password is not one:
 * whoever stole it signed in with it, so asking for it again proves nothing.
 *
 * Two-factor authentication rules out an emailed code, which would be the
 * weaker of the two. A passkey does not: without two-factor an emailed code
 * already signs in, and someone who lost their passkey has no other way.
 */
final readonly class ConfirmationMethods
{
    private function __construct(
        public bool $acceptsPasskey,
        public bool $acceptsAuthenticator,
        public bool $acceptsEmailedCode,
        public bool $acceptsPassword,
    ) {}

    public static function for(UserEloquentModel $user): self
    {
        $hasAuthenticator = $user->hasEnabledTwoFactorAuthentication();
        $hasPasskey = $user->passkeys()->exists();

        return new self(
            acceptsPasskey: $hasPasskey,
            acceptsAuthenticator: $hasAuthenticator,
            acceptsEmailedCode: ! $hasAuthenticator,
            acceptsPassword: ! $hasAuthenticator && ! $hasPasskey && $user->hasPassword() && ! self::emailIsSent(),
        );
    }

    /**
     * Fortify's check of a password typed to confirm it's them.
     */
    public static function passwordConfirms(UserEloquentModel $user, ?string $password): bool
    {
        return $password !== null
            && self::for($user)->acceptsPassword
            && Hash::check($password, $user->getAuthPassword());
    }

    /**
     * @return array{passkey: bool, authenticator: bool, emailed_code: bool, password: bool}
     */
    public function toArray(): array
    {
        return [
            'passkey' => $this->acceptsPasskey,
            'authenticator' => $this->acceptsAuthenticator,
            'emailed_code' => $this->acceptsEmailedCode,
            'password' => $this->acceptsPassword,
        ];
    }

    /**
     * Until an install has a mail server its emails only reach the log, where
     * most people can't read the code. Their password has to do until then,
     * or they could never turn on two-factor or add a passkey.
     */
    private static function emailIsSent(): bool
    {
        return Config::get('mail.mailers.'.Config::string('mail.default').'.transport') !== 'log';
    }
}
