<?php

declare(strict_types=1);

use App\Choice\ChoiceEloquentModel;
use App\Project\ProjectEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('lists the team’s live projects with their progress', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $project = ProjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Refit']);
    TicketEloquentModel::factory()->closed()->create(['team_id' => $user->current_team_id, 'project_id' => $project->id]);
    TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'project_id' => $project->id, 'due_on' => now()->subDay()->toDateString()]);
    ProjectEloquentModel::factory()->archived()->create(['team_id' => $user->current_team_id]);
    ProjectEloquentModel::factory()->create();

    actingAs($user)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/index')
            ->has('projects', 1)
            ->where('projects.0.name', 'Refit')
            ->where('projects.0.tickets_count', 2)
            ->where('projects.0.closed_tickets_count', 1)
            ->where('projects.0.overdue_tickets_count', 1)
            ->has('projectOptions.members'),
        );
});

it('hides restricted projects from people who are not members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $user = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $hidden = ProjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'visibility' => 'restricted', 'name' => 'Hidden']);
    $mine = ProjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'visibility' => 'restricted', 'name' => 'Mine']);
    $mine->members()->attach($user->id);

    actingAs($user)
        ->get(route('projects.index'))
        ->assertInertia(fn (Assert $page) => $page->has('projects', 1)->where('projects.0.name', 'Mine'));

    actingAs($user)->get(route('projects.show', $hidden->id))->assertNotFound();
});

it('shows restricted projects to the team’s owners and admins who are not members', function (TeamRoleEnum $role): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $user = $role === TeamRoleEnum::Owner ? $owner : UserEloquentModel::factory()->inTeam($owner->current_team_id, $role)->create();
    $restricted = ProjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'visibility' => 'restricted', 'name' => 'Restricted']);

    actingAs($user)
        ->get(route('projects.index'))
        ->assertInertia(fn (Assert $page) => $page->has('projects', 1)->where('projects.0.name', 'Restricted'));

    actingAs($user)->get(route('projects.show', $restricted->id))->assertOk();
})->with([TeamRoleEnum::Owner, TeamRoleEnum::Admin]);

it('searches, filters by status and sorts', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    ProjectEloquentModel::factory()->create([...$team, 'name' => 'Alpha refit', 'status' => 'in_progress', 'due_on' => '2026-12-20']);
    ProjectEloquentModel::factory()->create([...$team, 'name' => 'Beta refit', 'status' => 'in_progress', 'due_on' => '2026-12-01']);
    ProjectEloquentModel::factory()->create([...$team, 'name' => 'Gamma refit', 'status' => 'completed']);

    actingAs($user)
        ->get(route('projects.index', ['search' => 'refit', 'status' => 'in_progress', 'sort' => 'due_on']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('projects', 2)
            ->where('projects.0.name', 'Beta refit')
            ->where('filters.status', 'in_progress'),
        );
});

it('shows each project’s labels and filters by one', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $label = ChoiceEloquentModel::factory()->label()->create(['team_id' => $user->current_team_id, 'name' => 'Fit-out']);
    $labelled = ProjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Refit']);
    $labelled->labels()->attach($label);
    ProjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Audit']);

    actingAs($user)
        ->get(route('projects.index', ['label' => $label->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('projects', 1)
            ->where('projects.0.name', 'Refit')
            ->where('projects.0.labels.0.name', 'Fit-out')
            ->where('filters.label', $label->id),
        );
});
