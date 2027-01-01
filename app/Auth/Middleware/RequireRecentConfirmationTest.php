<?php

declare(strict_types=1);

use App\Secret\SecretEloquentModel;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('guards every change to how an account signs in', function (string $method, string $route): void {
    actingAs(UserEloquentModel::factory()->create())
        ->json($method, route($route))
        ->assertStatus(423)
        ->assertJson(['message' => "Confirm it's you, then try again."]);
})->with([
    'adding a passkey' => ['GET', 'passkey.registration-options'],
    'saving a passkey' => ['POST', 'passkey.store'],
    'turning two-factor on' => ['POST', 'two-factor.enable'],
    'turning two-factor off' => ['DELETE', 'two-factor.disable'],
    'reading the recovery codes' => ['GET', 'two-factor.recovery-codes'],
]);

it('asks again after ten minutes', function (): void {
    actingAs(UserEloquentModel::factory()->create())
        ->withSession(confirmedIdentity())
        ->get(route('security.edit'))
        ->assertOk();

    $this->travel(601)->seconds();

    actingAs(UserEloquentModel::factory()->create())
        ->get(route('security.edit'))
        ->assertRedirect(route('password.confirm'));
});

it("asks again for a secret after the team's time, and for the account after the server's", function (int $teamMinutes, int $secondsLater, int $secretStatus, int $accountStatus): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->findOrFail($user->current_team_id)->update(['secret_confirmation_minutes' => $teamMinutes]);
    $secret = SecretEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->withSession(confirmedIdentity());
    $this->travel($secondsLater)->seconds();

    $this->postJson(route('secrets.reveal', $secret->id))->assertStatus($secretStatus);
    $this->getJson(route('two-factor.recovery-codes'))->assertStatus($accountStatus);
})->with([
    'within a longer team time' => [30, 1795, 200, 423],
    'after a longer team time' => [30, 1805, 423, 423],
    'after a shorter team time' => [5, 305, 423, 200],
]);
