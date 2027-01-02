<?php

declare(strict_types=1);

use App\AuditLog\AuditLogEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('is off until the owner allows AI apps, and off again when they say so', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = TeamEloquentModel::query()->findOrFail($owner->current_team_id);

    actingAs($owner)
        ->withSession(confirmedIdentity())
        ->get(route('team.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('allowsAiApps', false));

    actingAs($owner)->patch(route('team.ai-apps.update'), ['allows_ai_apps' => true])->assertRedirect(route('team.edit'));

    expect($team->refresh()->allows_ai_apps)->toBeTrue()
        ->and(AuditLogEloquentModel::query()->where('auditable_id', $team->id)->where('event', 'updated')->sole()->new_values)
        ->toMatchArray(['allows_ai_apps' => true]);

    actingAs($owner)->patch(route('team.ai-apps.update'), ['allows_ai_apps' => false])->assertSessionHasNoErrors();

    expect($team->refresh()->allows_ai_apps)->toBeFalse();
});

it('forbids anyone but the owner, admins included', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $admin = UserEloquentModel::factory()->create(['current_team_id' => $team->id]);
    CreateTeamUser::fromIds(teamId: $team->id, userId: $admin->id, role: TeamRoleEnum::Admin);

    actingAs($admin)
        ->withSession(confirmedIdentity())
        ->patch(route('team.ai-apps.update'), ['allows_ai_apps' => true])
        ->assertForbidden();

    expect($team->refresh()->allows_ai_apps)->toBeFalse();
});

it('changes nothing until the owner confirms it is them', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->patch(route('team.ai-apps.update'), ['allows_ai_apps' => true])
        ->assertRedirect(route('password.confirm'));

    expect(TeamEloquentModel::query()->findOrFail($owner->current_team_id)->allows_ai_apps)->toBeFalse();
});
