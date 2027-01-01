<?php

declare(strict_types=1);

use App\AuditLog\AuditLogEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("lets the owner choose how long the team's secrets can be revealed, and go back to the server's time", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = TeamEloquentModel::query()->findOrFail($owner->current_team_id);

    actingAs($owner)
        ->withSession(confirmedIdentity())
        ->patch(route('team.secret-confirmation.update'), ['secret_confirmation_minutes' => '30'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('team.edit'));

    expect($team->refresh()->secret_confirmation_minutes)->toBe(30)
        ->and(AuditLogEloquentModel::query()->where('auditable_id', $team->id)->where('event', 'updated')->sole()->new_values)
        ->toMatchArray(['secret_confirmation_minutes' => 30]);

    actingAs($owner)
        ->patch(route('team.secret-confirmation.update'), ['secret_confirmation_minutes' => ''])
        ->assertSessionHasNoErrors();

    expect($team->refresh()->secret_confirmation_minutes)->toBeNull();
});

it('refuses a time that is not in the list', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->withSession(confirmedIdentity())
        ->patch(route('team.secret-confirmation.update'), ['secret_confirmation_minutes' => '600'])
        ->assertSessionHasErrors(['secret_confirmation_minutes' => 'Choose one of the times in the list.']);
});

it('forbids anyone but the owner, admins included', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $admin = UserEloquentModel::factory()->create(['current_team_id' => $team->id]);
    CreateTeamUser::fromIds(teamId: $team->id, userId: $admin->id, role: TeamRoleEnum::Admin);

    actingAs($admin)
        ->withSession(confirmedIdentity())
        ->patch(route('team.secret-confirmation.update'), ['secret_confirmation_minutes' => '60'])
        ->assertForbidden();

    expect($team->refresh()->secret_confirmation_minutes)->toBeNull();
});

it('changes nothing until the owner confirms it is them', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->patch(route('team.secret-confirmation.update'), ['secret_confirmation_minutes' => '60'])
        ->assertRedirect(route('password.confirm'));

    expect(TeamEloquentModel::query()->findOrFail($owner->current_team_id)->secret_confirmation_minutes)->toBeNull();
});

it("shows the team's time and the server's on the team settings page", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->findOrFail($owner->current_team_id)->update(['secret_confirmation_minutes' => 5]);

    actingAs($owner)
        ->get(route('team.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('secretConfirmation', ['minutes' => 5, 'options' => [5, 10, 15, 30, 60], 'server_duration' => '10 minutes']));
});
