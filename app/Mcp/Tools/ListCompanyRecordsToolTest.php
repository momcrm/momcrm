<?php

declare(strict_types=1);

use App\Asset\AssetEloquentModel;
use App\Contract\ContractEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Location\LocationEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListCompanyRecordsTool;
use App\Service\ServiceEloquentModel;
use App\User\UserEloquentModel;

it('lists one kind of record of the company', function (string $kind, string $model, string $label): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $record = $model::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, $label => 'The one we want']);
    $model::factory()->create(['team_id' => $teamId, 'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $teamId])->id]);

    MomCrmServer::actingAs($user)->tool(ListCompanyRecordsTool::class, ['company_id' => $company->id, 'kind' => $kind])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 1, "{$kind}.0.id" => $record->id, "{$kind}.0.{$label}" => 'The one we want']);
})->with([
    ['locations', LocationEloquentModel::class, 'name'],
    ['assets', AssetEloquentModel::class, 'name'],
    ['services', ServiceEloquentModel::class, 'name'],
    ['contracts', ContractEloquentModel::class, 'title'],
]);

it('goes through the pages', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    AssetEloquentModel::factory()->count(26)->create(['team_id' => $teamId, 'customer_id' => $company->id]);

    MomCrmServer::actingAs($user)->tool(ListCompanyRecordsTool::class, ['company_id' => $company->id, 'kind' => 'assets', 'page' => 2])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 26, 'page' => 2, 'last_page' => 2])
        ->assertStructuredContentCount(1, 'assets');
});

it('leaves out archived services', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    ServiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'archived_at' => now()]);

    MomCrmServer::actingAs($user)->tool(ListCompanyRecordsTool::class, ['company_id' => $company->id, 'kind' => 'services'])
        ->assertOk()
        ->assertStructuredContentPath('total', 0);
});

it('has no kind for secrets', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListCompanyRecordsTool::class, ['company_id' => $company->id, 'kind' => 'secrets'])->assertHasErrors();
});
