<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\CreateLeadTool;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;

beforeEach(fn () => letAiAppMakeChanges());

it("adds the lead in the team's default status", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    MomCrmServer::actingAs($user)->tool(CreateLeadTool::class, ['organization' => 'Harbour Dental', 'email' => 'hello@harbour.test', 'owner_id' => 'me'])
        ->assertOk()
        ->assertStructuredContentPaths(['name' => 'Harbour Dental', 'owner.id' => $user->id]);

    expect(LeadEloquentModel::query()->sole())
        ->team_id->toBe($teamId)
        ->owner_id->toBe($user->id)
        ->status_id->not->toBeNull();
});

it('needs a name or an organisation', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    MomCrmServer::actingAs($user)->tool(CreateLeadTool::class, ['email' => 'hello@harbour.test'])->assertHasErrors(['Give the lead a first name or an organisation.']);
});

it("keeps to the team's access rules", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['lead'], 'actions' => ['create']]);

    MomCrmServer::actingAs($member)->tool(CreateLeadTool::class, ['organization' => 'Harbour Dental'])->assertHasErrors();

    expect(LeadEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
