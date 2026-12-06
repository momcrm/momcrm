<?php

declare(strict_types=1);

use App\Auth\Actions\RefuseSignUp;
use App\Auth\AuthSession;
use App\SocialAccount\SocialAccountEloquentModel;
use App\Team\Actions\FindTeam;
use App\Team\TeamEloquentModel;
use App\TeamInvitation\TeamInvitationEloquentModel;
use App\TeamUser\Actions\FindTeamUser;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\post;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    config()->set('app.open_signup', true);
});

it('creates a verified, passwordless account with a personal team and starts onboarding', function (): void {
    withSession([AuthSession::VERIFIED_EMAIL => 'ada@acme.test'])
        ->post(route('signup.profile.store'), ['first_name' => ' Ada ', 'last_name' => 'Lovelace'])
        ->assertRedirect(route('dashboard'));

    $user = UserEloquentModel::query()->where('email', 'ada@acme.test')->sole();
    expect($user)
        ->name->toBe('Ada Lovelace')
        ->first_name->toBe('Ada')
        ->last_name->toBe('Lovelace')
        ->password->toBeNull()
        ->email_verified_at->not->toBeNull()
        ->onboarded_at->toBeNull();
    $team = FindTeam::byId($user->current_team_id);
    expect($team->getName()->toString())->toBe("Ada Lovelace's Team")
        ->and(FindTeamUser::byTeamAndUser($team->getId()->toString(), $user->id)->getRole()->toEnum())->toBe(TeamRoleEnum::Owner);
    assertAuthenticatedAs($user);
});

it('saves an optional password, hashed', function (): void {
    withSession([AuthSession::VERIFIED_EMAIL => 'ada@acme.test'])
        ->post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'password' => 'a-long-passphrase']);

    expect(Hash::check('a-long-passphrase', (string) UserEloquentModel::query()->sole()->password))->toBeTrue();
});

it('announces the new account so listeners such as invitations run', function (): void {
    Event::fake([Registered::class]);

    withSession([AuthSession::VERIFIED_EMAIL => 'ada@acme.test'])->post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace']);

    Event::assertDispatched(Registered::class, fn (Registered $event): bool => $event->user->email === 'ada@acme.test');
});

it('links the Google or Microsoft account that started the sign-up', function (): void {
    withSession([
        AuthSession::VERIFIED_EMAIL => 'ada@acme.test',
        AuthSession::PENDING_SOCIAL => ['provider' => 'google', 'provider_user_id' => 'g-123', 'email' => 'ada@acme.test'],
    ])->post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace']);

    expect(SocialAccountEloquentModel::query()->sole())
        ->provider->toBe('google')
        ->provider_user_id->toBe('g-123')
        ->user_id->toBe(UserEloquentModel::query()->sole()->id);
});

it('requires a first and a last name', function (): void {
    withSession([AuthSession::VERIFIED_EMAIL => 'ada@acme.test'])
        ->post(route('signup.profile.store'), ['first_name' => '', 'last_name' => ''])
        ->assertSessionHasErrors(['first_name' => 'Enter your first name.', 'last_name' => 'Enter your last name.']);

    expect(UserEloquentModel::query()->exists())->toBeFalse();
});

it('creates nothing without a proven email', function (): void {
    post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace'])->assertRedirectToRoute('signup');

    expect(UserEloquentModel::query()->exists())->toBeFalse();
    assertGuest();
});

it('refuses an address without an invitation when sign-up is closed', function (): void {
    config()->set('app.open_signup', false);
    UserEloquentModel::factory()->withPersonalTeam()->create();
    $teams = TeamEloquentModel::query()->count();

    withSession([
        AuthSession::VERIFIED_EMAIL => 'ada@acme.test',
        AuthSession::PENDING_SOCIAL => ['provider' => 'google', 'provider_user_id' => 'g-123', 'email' => 'ada@acme.test'],
    ])
        ->post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
        ->assertRedirectToRoute('login')
        ->assertSessionHas(AuthSession::SIGN_UP_REFUSED, RefuseSignUp::message())
        ->assertSessionMissing(AuthSession::VERIFIED_EMAIL)
        ->assertSessionMissing(AuthSession::PENDING_SOCIAL);

    expect(UserEloquentModel::query()->where('email', 'ada@acme.test')->exists())->toBeFalse()
        ->and(TeamEloquentModel::query()->count())->toBe($teams)
        ->and(SocialAccountEloquentModel::query()->exists())->toBeFalse();
    assertGuest();
});

it('refuses an address whose invitation has expired or been accepted when sign-up is closed', function (array $attributes): void {
    config()->set('app.open_signup', false);
    TeamInvitationEloquentModel::factory()->create(['email' => 'ada@acme.test', ...$attributes]);

    withSession([AuthSession::VERIFIED_EMAIL => 'ada@acme.test'])
        ->post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
        ->assertRedirectToRoute('login');

    expect(UserEloquentModel::query()->where('email', 'ada@acme.test')->exists())->toBeFalse();
})->with([
    'expired' => [['expires_at' => now()->subDay()]],
    'accepted' => [['accepted_at' => now()->subDay()]],
]);

it('creates the account of an invited address when sign-up is closed', function (): void {
    config()->set('app.open_signup', false);
    TeamInvitationEloquentModel::factory()->create(['email' => 'ada@acme.test']);

    withSession([AuthSession::VERIFIED_EMAIL => 'ada@acme.test'])
        ->post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
        ->assertRedirect(route('dashboard'));

    assertAuthenticatedAs(UserEloquentModel::query()->where('email', 'ada@acme.test')->sole());
});

it('creates the first account on an install with no users when sign-up is closed', function (): void {
    config()->set('app.open_signup', false);

    withSession([AuthSession::VERIFIED_EMAIL => 'ada@acme.test'])
        ->post(route('signup.profile.store'), ['first_name' => 'Ada', 'last_name' => 'Lovelace'])
        ->assertRedirect(route('dashboard'));

    assertAuthenticatedAs(UserEloquentModel::query()->sole());
});
