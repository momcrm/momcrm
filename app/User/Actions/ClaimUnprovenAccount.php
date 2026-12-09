<?php

declare(strict_types=1);

namespace App\User\Actions;

use App\Shared\Types;
use App\SocialAccount\Properties\UserId;
use App\SocialAccount\SocialAccountEloquentModel;
use App\User\Properties\EmailVerifiedAt;
use App\User\Properties\Password;
use App\User\Properties\PendingEmail;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hands an account whose email address was never proven to the person who
 * has now proven it. Every other way in goes: its password, passkeys,
 * two-factor setup, linked Google and Microsoft accounts and the browsers
 * signed in to it. Whoever put the address on the account without owning it
 * is left with no way back in.
 *
 * Only accounts from before an email change had to be confirmed can be in
 * this state.
 */
final readonly class ClaimUnprovenAccount
{
    public function __construct(
        private UserEloquentModel $user,
    ) {}

    public function __invoke(): UserEloquentModel
    {
        return DB::transaction(function (): UserEloquentModel {
            $this->user->passkeys()->delete();

            SocialAccountEloquentModel::query()
                ->where(UserId::getDatabaseTableColumnName(), $this->user->id)
                ->delete();

            if (Config::string('session.driver') === 'database') {
                DB::connection(Types::nullableString(Config::get('session.connection')))
                    ->table(Config::string('session.table'))
                    ->where('user_id', $this->user->id)
                    ->delete();
            }

            $this->user->forceFill([
                Password::getDatabaseTableColumnName() => null,
                PendingEmail::getDatabaseTableColumnName() => null,
                EmailVerifiedAt::getDatabaseTableColumnName() => CarbonImmutable::now(),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'remember_token' => Str::random(60),
            ])->save();

            return $this->user;
        });
    }

    public static function for(UserEloquentModel $user): UserEloquentModel
    {
        return new self($user)->handle();
    }

    public function handle(): UserEloquentModel
    {
        return $this->__invoke();
    }

    public function execute(): UserEloquentModel
    {
        return $this->__invoke();
    }
}
