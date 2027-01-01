<?php

declare(strict_types=1);

use App\Auth\AuthSession;
use App\User\UserEloquentModel;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PragmaRX\Google2FA\Google2FA;

use function Pest\Laravel\actingAs;

it('confirms it is you with the code your authenticator app shows', function (): void {
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
    $user = UserEloquentModel::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);

    actingAs($user)
        ->postJson(route('password.confirm.authenticator'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertOk()
        ->assertSessionHas(AuthSession::PASSWORD_CONFIRMED_AT);
});

it('refuses a wrong code, and stops after five tries', function (): void {
    $secret = app(TwoFactorAuthenticationProvider::class)->generateSecretKey();
    $user = UserEloquentModel::factory()->withTwoFactor()->create(['two_factor_secret' => encrypt($secret)]);
    $wrongCode = app(Google2FA::class)->getCurrentOtp($secret) === '000000' ? '000001' : '000000';

    foreach (range(1, 5) as $attempt) {
        actingAs($user)
            ->postJson(route('password.confirm.authenticator'), ['code' => $wrongCode])
            ->assertJsonValidationErrorFor('code')
            ->assertSessionMissing(AuthSession::PASSWORD_CONFIRMED_AT);
    }

    actingAs($user)->postJson(route('password.confirm.authenticator'), ['code' => $wrongCode])->assertTooManyRequests();
});

it('takes a recovery code once', function (): void {
    $user = UserEloquentModel::factory()->withTwoFactor()->create();

    actingAs($user)
        ->postJson(route('password.confirm.authenticator'), ['recovery_code' => 'recovery-code-1'])
        ->assertOk()
        ->assertSessionHas(AuthSession::PASSWORD_CONFIRMED_AT);

    actingAs($user->refresh())
        ->postJson(route('password.confirm.authenticator'), ['recovery_code' => 'recovery-code-1'])
        ->assertJsonValidationErrorFor('recovery_code');
});

it('refuses someone who has no two-factor authentication', function (): void {
    actingAs(UserEloquentModel::factory()->create())
        ->postJson(route('password.confirm.authenticator'), ['code' => '123456'])
        ->assertJsonValidationErrorFor('code')
        ->assertSessionMissing(AuthSession::PASSWORD_CONFIRMED_AT);
});
