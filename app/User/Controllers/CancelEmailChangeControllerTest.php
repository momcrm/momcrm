<?php

declare(strict_types=1);

use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('drops the new address and keeps the email as it is', function (): void {
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test', 'pending_email' => 'new@acme.test']);

    actingAs($user)
        ->delete(route('profile.email.cancel'))
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->only(['email', 'pending_email']))->toBe(['email' => 'old@acme.test', 'pending_email' => null]);
});

it('sends a guest to log in', function (): void {
    delete(route('profile.email.cancel'))->assertRedirect(route('login'));
});
