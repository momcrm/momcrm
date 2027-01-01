<?php

declare(strict_types=1);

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
