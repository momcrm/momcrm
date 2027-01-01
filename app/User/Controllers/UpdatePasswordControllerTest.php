<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Auth\AuthSession;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\flushSession;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    withSession(confirmedIdentity());
});

it('updates the password', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

it('requires the correct current password', function (): void {
    actingAs(UserEloquentModel::factory()->create())
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('security.edit'));
});

it('records the password change in the account activity', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    expect(ActivityEloquentModel::query()->where('user_id', $user->id)->pluck('type')->all())
        ->toBe([ActivityTypeEnum::PasswordChanged->value]);
});

it('lets someone who signs in with codes set a first password without a current one', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['password' => null]);

    actingAs($user)
        ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => time()])
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'password' => 'a-long-passphrase',
            'password_confirmation' => 'a-long-passphrase',
        ])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Password set.']);

    expect(Hash::check('a-long-passphrase', (string) $user->fresh()->password))->toBeTrue();
});

it("sends someone without a password to confirm it's them before they set a first one", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['password' => null]);

    actingAs($user)
        ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => 0])
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'password' => 'a-long-passphrase',
            'password_confirmation' => 'a-long-passphrase',
        ])
        ->assertRedirect(route('password.confirm'));

    expect($user->fresh()->password)->toBeNull();
});

it('still needs the current password to change an existing one', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'password' => 'a-long-passphrase',
            'password_confirmation' => 'a-long-passphrase',
        ])
        ->assertSessionHasErrors(['current_password' => 'The current password field is required.']);
});

it("sends someone who only knows the password to confirm it's them", function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => 0])
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('password.confirm'));

    expect(Hash::check('password', (string) $user->fresh()?->password))->toBeTrue();
});

it('signs every other browser out, and not this one', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    $signIn = function () use ($user): array {
        Auth::forgetGuards();
        flushSession();
        post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasNoErrors();
        get(route('profile.edit'))->assertOk();

        return session()->all();
    };
    $useBrowser = function (array $session): void {
        Auth::forgetGuards();
        flushSession();
        withSession($session);
    };

    $intruder = $signIn();
    $signIn();

    withSession(confirmedIdentity());
    put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();
    $mine = session()->all();

    $useBrowser($mine);
    get(route('profile.edit'))->assertOk();

    $useBrowser($intruder);
    get(route('profile.edit'))->assertRedirect(route('login'));
});
