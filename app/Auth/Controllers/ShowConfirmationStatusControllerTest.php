<?php

declare(strict_types=1);

use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('never offers a password where emails are sent', function (): void {
    actingAs(UserEloquentModel::factory()->create(['email' => 'sam@acme.test']))
        ->getJson(route('password.confirm.status'))
        ->assertExactJson([
            'confirmed' => false,
            'duration' => '10 minutes',
            'methods' => ['passkey' => false, 'authenticator' => false, 'emailed_code' => true, 'password' => false],
            'email' => 'sam@acme.test',
        ]);
});

it('offers the authenticator app and not an emailed code once two-factor is on', function (): void {
    config(['mail.default' => 'log']);

    actingAs(UserEloquentModel::factory()->withTwoFactor()->create())
        ->getJson(route('password.confirm.status'))
        ->assertJsonPath('methods', ['passkey' => false, 'authenticator' => true, 'emailed_code' => false, 'password' => false]);
});

it('keeps an emailed code for someone who may have lost their only passkey', function (): void {
    $user = UserEloquentModel::factory()->create();
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'credential-1', 'credential' => ['id' => 'credential-1']]);

    actingAs($user)
        ->getJson(route('password.confirm.status'))
        ->assertJsonPath('methods', ['passkey' => true, 'authenticator' => false, 'emailed_code' => true, 'password' => false]);
});

it('offers a password while the install only writes its emails to the log', function (): void {
    config(['mail.default' => 'log']);

    actingAs(UserEloquentModel::factory()->create())
        ->getJson(route('password.confirm.status'))
        ->assertJsonPath('methods', ['passkey' => false, 'authenticator' => false, 'emailed_code' => true, 'password' => true]);
});

it('says when someone confirmed a moment ago', function (): void {
    actingAs(UserEloquentModel::factory()->create())
        ->withSession(confirmedIdentity())
        ->getJson(route('password.confirm.status'))
        ->assertJsonPath('confirmed', true);
});

it("gives the team's time for its secrets and the server's for everything else", function (): void {
    config(['auth.password_timeout' => 5400]);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->findOrFail($user->current_team_id)->update(['secret_confirmation_minutes' => 30]);

    actingAs($user)->getJson(route('password.confirm.status', ['purpose' => 'secrets']))->assertJsonPath('duration', '30 minutes');
    actingAs($user)->getJson(route('password.confirm.status', ['purpose' => 'account']))->assertJsonPath('duration', '1 hour 30 minutes');
});
