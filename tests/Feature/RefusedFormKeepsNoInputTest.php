<?php

declare(strict_types=1);

use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('sends a refused form back with its errors and none of what was typed, which may be a password', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->from(route('connectors.index'))
        ->post(route('connectors.store', 'imap'), ['from_address' => 'not an address', 'imap_password' => 'correct horse battery staple'])
        ->assertRedirect(route('connectors.index'))
        ->assertSessionHasErrors('from_address');

    expect(session()->getOldInput())->toBe([])
        ->and(json_encode(session()->all()))->not->toContain('correct horse battery staple');
});

it('still answers a refused request for JSON with its errors', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->postJson(route('connectors.store', 'imap'), ['from_address' => 'not an address'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('from_address');
});
