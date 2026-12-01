<?php

declare(strict_types=1);

use App\Team\TeamEloquentModel;
use App\Team\TeamSidebar;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("shows owners and admins the team's sidebar, the default until it is changed", function (): void {
    $team = TeamEloquentModel::factory()->create();
    $admin = UserEloquentModel::factory()->inTeam($team->id, TeamRoleEnum::Admin)->create();

    actingAs($admin)
        ->get(route('sidebar-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/sidebar')
            ->where('sidebar', TeamSidebar::default())
            ->where('isDefault', true),
        );
});

it('forbids members from arranging the sidebar', function (): void {
    $team = TeamEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->inTeam($team->id)->create())
        ->get(route('sidebar-settings.edit'))
        ->assertForbidden();
});
