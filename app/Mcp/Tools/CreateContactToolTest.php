<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\CreateContactTool;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;

beforeEach(fn () => letAiAppMakeChanges());

it('adds the contact, without portal access or invoices whatever the app sends', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);

    MomCrmServer::actingAs($user)->tool(CreateContactTool::class, [
        'company_id' => $company->id,
        'first_name' => 'Mia',
        'last_name' => 'Wong',
        'email' => 'mia@harbour.test',
        'portal_access' => true,
        'receives_invoices' => true,
        'is_primary' => true,
    ])
        ->assertOk()
        ->assertStructuredContentPaths(['name' => 'Mia Wong', 'company' => ['id' => $company->id, 'name' => 'Harbour Dental']]);

    expect(ContactEloquentModel::query()->sole())
        ->team_id->toBe($teamId)
        ->email->toBe('mia@harbour.test')
        ->portal_access->toBeFalse()
        ->receives_invoices->toBeFalse()
        ->is_primary->toBeFalse();
});

it("does not add one to another team's company", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    MomCrmServer::actingAs($user)->tool(CreateContactTool::class, ['company_id' => CustomerEloquentModel::factory()->create()->id, 'first_name' => 'Mia'])
        ->assertHasErrors(['Choose the company this contact works for.']);
});

it("keeps to the team's access rules", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['contact'], 'actions' => ['create']]);
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($member)->tool(CreateContactTool::class, ['company_id' => $company->id, 'first_name' => 'Mia'])->assertHasErrors();

    expect(ContactEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
