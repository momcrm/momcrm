<?php

declare(strict_types=1);

use App\UpdateConnection\UpdateConnectionEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('forgets the token for one host', function (): void {
    UpdateConnectionEloquentModel::factory()->create();
    UpdateConnectionEloquentModel::factory()->coolify()->create();

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->delete(route('environment.update.disconnect', 'railway'))
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MomCRM no longer has a Railway token.']);

    assertDatabaseCount('update_connections', 1);
    assertDatabaseHas('update_connections', ['method' => 'coolify']);
});

it('forbids anyone who is not a platform admin', function (): void {
    UpdateConnectionEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->delete(route('environment.update.disconnect', 'railway'))
        ->assertForbidden();

    assertDatabaseCount('update_connections', 1);
});
