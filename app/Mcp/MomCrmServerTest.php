<?php

declare(strict_types=1);

use App\Article\ArticleEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetArticleTool;
use App\Mcp\Tools\GetCompanyTool;
use App\Mcp\Tools\GetContactTool;
use App\Mcp\Tools\GetDealTool;
use App\Mcp\Tools\GetInvoiceTool;
use App\Mcp\Tools\GetLeadTool;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\ListArticlesTool;
use App\Mcp\Tools\ListCompaniesTool;
use App\Mcp\Tools\ListCompanyRecordsTool;
use App\Mcp\Tools\ListContactsTool;
use App\Mcp\Tools\ListDealsTool;
use App\Mcp\Tools\ListInvoicesTool;
use App\Mcp\Tools\ListLeadsTool;
use App\Mcp\Tools\ListProjectsTool;
use App\Project\ProjectEloquentModel;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\postJson;

it("gives nothing of another team's records", function (string $get, string $list, string $model): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $theirs = $model::factory()->create();

    MomCrmServer::actingAs($user)->tool($get, ['id' => $theirs->id])->assertHasErrors(['There is no such']);
    MomCrmServer::actingAs($user)->tool($list)->assertOk()->assertStructuredContentPath('total', 0);
})->with([
    [GetProjectTool::class, ListProjectsTool::class, ProjectEloquentModel::class],
    [GetCompanyTool::class, ListCompaniesTool::class, CustomerEloquentModel::class],
    [GetContactTool::class, ListContactsTool::class, ContactEloquentModel::class],
    [GetLeadTool::class, ListLeadsTool::class, LeadEloquentModel::class],
    [GetDealTool::class, ListDealsTool::class, DealEloquentModel::class],
    [GetInvoiceTool::class, ListInvoicesTool::class, InvoiceEloquentModel::class],
    [GetArticleTool::class, ListArticlesTool::class, ArticleEloquentModel::class],
]);

it("gives nothing of what another team's company has", function (): void {
    MomCrmServer::actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->tool(ListCompanyRecordsTool::class, ['company_id' => CustomerEloquentModel::factory()->create()->id, 'kind' => 'assets'])
        ->assertHasErrors(['There is no such company in this team.']);
});

it('offers every tool in one page, none of which change anything', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['allows_ai_apps' => true]);

    $response = postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], [
        'Authorization' => 'Bearer '.connectAiApp($user)['access_token'],
        'Accept' => 'application/json, text/event-stream',
    ])->assertOk()->assertJsonMissingPath('result.nextCursor');

    expect($response->json('result.tools'))->toHaveCount(19)
        ->and(array_filter($response->json('result.tools'), fn (array $tool): bool => $tool['annotations']['readOnlyHint'] !== true))->toBe([]);
});
