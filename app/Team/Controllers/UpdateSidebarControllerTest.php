<?php

declare(strict_types=1);

use App\Team\TeamEloquentModel;
use App\Team\TeamSidebar;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("saves the team's sidebar, with anything left out put back where the default has it", function (): void {
    $team = TeamEloquentModel::factory()->create();
    $admin = UserEloquentModel::factory()->inTeam($team->id, TeamRoleEnum::Admin)->create();

    actingAs($admin)
        ->put(route('sidebar-settings.update'), [
            'sections' => [
                ['type' => 'block', 'key' => 'favorites'],
                ['type' => 'links', 'title' => 'Daily', 'items' => ['tickets', 'inbox']],
            ],
            'hidden' => ['home'],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('sidebar-settings.edit');

    $saved = $team->refresh()->sidebar_layout;

    expect($saved)->toEqual(TeamSidebar::resolve($saved))
        ->and(array_slice($saved['sections'] ?? [], 0, 3))->toEqual([
            ['type' => 'block', 'key' => 'favorites'],
            ['type' => 'links', 'title' => 'Daily', 'items' => ['tickets', 'inbox']],
            ['type' => 'links', 'title' => null, 'items' => ['my-tickets']],
        ])
        ->and($saved['hidden'] ?? null)->toBe(['home']);
});

it('rejects keys the sidebar does not have and overlong headings', function (array $sections, string $error): void {
    $team = TeamEloquentModel::factory()->create();
    $admin = UserEloquentModel::factory()->inTeam($team->id, TeamRoleEnum::Admin)->create();

    actingAs($admin)
        ->put(route('sidebar-settings.update'), ['sections' => $sections, 'hidden' => []])
        ->assertSessionHasErrors($error);

    expect($team->refresh()->sidebar_layout)->toBeNull();
})->with([
    'unknown link' => [[['type' => 'links', 'title' => 'Work', 'items' => ['reports']]], 'sections.0.items.0'],
    'block as a link' => [[['type' => 'links', 'title' => 'Work', 'items' => ['favorites']]], 'sections.0.items.0'],
    'unknown block' => [[['type' => 'block', 'key' => 'tickets']], 'sections.0.key'],
    'long heading' => [[['type' => 'links', 'title' => str_repeat('a', 41), 'items' => []]], 'sections.0.title'],
]);

it('forbids members from saving the sidebar', function (): void {
    $team = TeamEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->inTeam($team->id)->create())
        ->put(route('sidebar-settings.update'), ['sections' => [], 'hidden' => []])
        ->assertForbidden();
});
