<?php

declare(strict_types=1);

use App\Team\TeamEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("puts the team's sidebar back to the default", function (): void {
    $team = TeamEloquentModel::factory()->create(['sidebar_layout' => ['sections' => [], 'hidden' => ['home']]]);
    $admin = UserEloquentModel::factory()->inTeam($team->id, TeamRoleEnum::Admin)->create();

    actingAs($admin)
        ->delete(route('sidebar-settings.reset'))
        ->assertRedirectToRoute('sidebar-settings.edit');

    expect($team->refresh()->sidebar_layout)->toBeNull();
});

it('forbids members from resetting the sidebar', function (): void {
    $team = TeamEloquentModel::factory()->create(['sidebar_layout' => ['sections' => [], 'hidden' => ['home']]]);

    actingAs(UserEloquentModel::factory()->inTeam($team->id)->create())
        ->delete(route('sidebar-settings.reset'))
        ->assertForbidden();

    expect($team->refresh()->sidebar_layout)->not->toBeNull();
});
