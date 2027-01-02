<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\SearchTool;
use App\Project\ProjectEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;

it('finds records by name, calls customers companies and leaves out what the person cannot see', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: (string) $owner->current_team_id, userId: $member->id);
    $company = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Harbour Dental']);
    CustomerEloquentModel::factory()->create(['name' => 'Harbour of another team']);
    ProjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Harbour secret', 'visibility' => 'restricted']);

    MomCrmServer::actingAs($member)->tool(SearchTool::class, ['query' => 'harbour'])
        ->assertOk()
        ->assertExactStructuredContent(['companies' => [[
            'id' => $company->id,
            'title' => 'Harbour Dental',
            'subtitle' => $company->email,
            'url' => route('customers.show', $company->id),
        ]]]);
});

it('says so when nothing matches', function (): void {
    MomCrmServer::actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->tool(SearchTool::class, ['query' => 'harbour'])
        ->assertOk()
        ->assertSee('Nothing in this team matches that.');
});

it('needs something to look for', function (): void {
    MomCrmServer::actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->tool(SearchTool::class)
        ->assertHasErrors();
});
