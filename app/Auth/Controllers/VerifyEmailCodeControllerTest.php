<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Auth\Actions\RefuseSignUp;
use App\Auth\AuthSession;
use App\Contact\ContactEloquentModel;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodeRequester;
use App\SocialAccount\SocialAccountEloquentModel;
use App\TeamInvitation\TeamInvitationEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    config()->set('app.open_signup', true);
});

function emailCodeFor(string $email, string $code = '123456', array $attributes = []): EmailCodeEloquentModel
{
    return EmailCodeEloquentModel::factory()->create(['email' => $email, 'code_hash' => VerifyEmailCode::hash($code), ...$attributes]);
}

it('logs an existing account in', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect(route('dashboard'));

    assertAuthenticatedAs($user);
});

it('sends a two-factor account to the two-factor challenge', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->withTwoFactor()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirectToRoute('two-factor.login')
        ->assertSessionHas('login.id', $user->id);

    assertGuest();
});

it('moves a new address on to "What should we call you?"', function (): void {
    emailCodeFor('new@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'new@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirectToRoute('signup.profile')
        ->assertSessionHas(AuthSession::VERIFIED_EMAIL, 'new@acme.test');

    assertGuest();
});

it('rejects a wrong code and counts the try', function (): void {
    $emailCode = emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '654321'])
        ->assertSessionHasErrors(['code' => "That code isn't right. Check the email and try again."]);

    expect($emailCode->fresh()->attempts)->toBe(1);
    assertGuest();
});

it('rejects an expired code', function (): void {
    emailCodeFor('sam@acme.test', attributes: ['expires_at' => now()->subMinute()]);

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => 'That code has expired. Send a new one.']);
});

it('stops accepting a code after five wrong tries, even the right one', function (): void {
    emailCodeFor('sam@acme.test', attributes: ['attempts' => 5]);

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => 'Too many wrong tries. Send a new code.']);

    assertGuest();
});

it('only accepts a code once', function (): void {
    UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test', attributes: ['consumed_at' => now()]);

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => 'That code has expired. Send a new one.']);
});

it('signs the only portal contact for the address in to the portal', function (): void {
    $contact = ContactEloquentModel::factory()->withPortalAccess()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect(route('home'));

    assertAuthenticatedAs($contact, 'portal');
    assertGuest('web');
    expect(UserEloquentModel::query()->where('email', 'sam@acme.test')->exists())->toBeFalse();
});

it('asks which customer when the address is a portal contact at several', function (): void {
    ContactEloquentModel::factory()->withPortalAccess()->count(2)->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirectToRoute('portal.choose')
        ->assertSessionHas(AuthSession::PROVEN_EMAIL, 'sam@acme.test');

    assertGuest('portal');
});

it('asks where to go when the address is both staff and a portal contact', function (): void {
    UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test']);
    ContactEloquentModel::factory()->withPortalAccess()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirectToRoute('portal.choose');

    assertGuest('web');
    assertGuest('portal');
});

it('treats a contact without portal access as a new address', function (): void {
    ContactEloquentModel::factory()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirectToRoute('signup.profile');
});

it('records a wrong code, and running out of tries, against the account', function (int $attempts, string $type): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test', attributes: ['attempts' => $attempts]);

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '654321'])
        ->assertSessionHasErrors('code');

    $activity = ActivityEloquentModel::query()->where('user_id', $user->id)->whereIn('type', ['sign_in_failed', 'sign_in_locked_out'])->sole();

    expect($activity->type)->toBe($type)
        ->and($activity->team_id)->toBeNull()
        ->and($activity->details)->toEqual(['method' => 'email_code']);
})->with([
    'a wrong code' => [0, 'sign_in_failed'],
    'the last try' => [4, 'sign_in_locked_out'],
    'no tries left' => [5, 'sign_in_locked_out'],
]);

it('records no failed sign-in for an expired code or an address with no account', function (): void {
    UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test']);
    emailCodeFor('sam@acme.test', attributes: ['expires_at' => now()->subMinute()]);
    emailCodeFor('new@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])->post(route('auth.code.verify'), ['code' => '123456']);
    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'new@acme.test'])->post(route('auth.code.verify'), ['code' => '654321']);

    expect(ActivityEloquentModel::query()->whereIn('type', ['sign_in_failed', 'sign_in_locked_out'])->exists())->toBeFalse();
});

it('turns a new address away on the log-in page when sign-up is closed', function (): void {
    config()->set('app.open_signup', false);
    UserEloquentModel::factory()->withPersonalTeam()->create();
    emailCodeFor('new@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'new@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirectToRoute('login')
        ->assertSessionHas(AuthSession::SIGN_UP_REFUSED, RefuseSignUp::message())
        ->assertSessionMissing(AuthSession::VERIFIED_EMAIL);

    assertGuest();
    expect(UserEloquentModel::query()->where('email', 'new@acme.test')->exists())->toBeFalse();
});

it('moves an invited address on to "What should we call you?" when sign-up is closed', function (): void {
    config()->set('app.open_signup', false);
    TeamInvitationEloquentModel::factory()->create(['email' => 'new@acme.test']);
    emailCodeFor('new@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'new@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirectToRoute('signup.profile')
        ->assertSessionHas(AuthSession::VERIFIED_EMAIL, 'new@acme.test');
});

it('still logs existing staff and portal contacts in when sign-up is closed', function (): void {
    config()->set('app.open_signup', false);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'staff@acme.test']);
    $contact = ContactEloquentModel::factory()->withPortalAccess()->create(['email' => 'contact@acme.test']);
    emailCodeFor('staff@acme.test');
    emailCodeFor('contact@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'contact@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect(route('home'));

    assertAuthenticatedAs($contact, 'portal');
    expect(UserEloquentModel::query()->where('email', 'contact@acme.test')->exists())->toBeFalse();

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'staff@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect(route('dashboard'));

    assertAuthenticatedAs($user);
});

it('hands an account whose address was never proven to whoever proves it, with no other way in left', function (): void {
    config()->set('session.driver', 'database');
    $user = UserEloquentModel::factory()->withPersonalTeam()->withTwoFactor()->unverified()->create([
        'email' => 'sam@acme.test',
        'pending_email' => 'other@acme.test',
        'remember_token' => 'squatters-cookie',
    ]);
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'credential-1', 'credential' => ['id' => 'credential-1']]);
    SocialAccountEloquentModel::factory()->create(['user_id' => $user->id]);
    DB::table('sessions')->insert(['id' => 'squatters-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect(route('dashboard'));

    assertAuthenticatedAs($user);
    $user->refresh();

    expect($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull()
        ->and($user->pending_email)->toBeNull()
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->remember_token)->not->toBe('squatters-cookie')
        ->and($user->passkeys()->exists())->toBeFalse()
        ->and(SocialAccountEloquentModel::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'squatters-session')->exists())->toBeFalse();
});

it('leaves the ways in to an account whose address is proven', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test']);
    SocialAccountEloquentModel::factory()->create(['user_id' => $user->id]);
    emailCodeFor('sam@acme.test');

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertRedirect(route('dashboard'));

    expect($user->refresh()->password)->not->toBeNull()
        ->and(SocialAccountEloquentModel::query()->where('user_id', $user->id)->exists())->toBeTrue();
});

it('does not take a code another browser asked for, or use up its tries', function (): void {
    UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test']);
    $emailCode = emailCodeFor('sam@acme.test');

    withSession([EmailCodeRequester::SESSION_KEY => 'a-strangers-browser', AuthSession::PENDING_EMAIL => 'sam@acme.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => 'That code has expired. Send a new one.']);

    assertGuest();
    expect($emailCode->fresh()->only(['attempts', 'consumed_at']))->toBe(['attempts' => 0, 'consumed_at' => null]);
});
