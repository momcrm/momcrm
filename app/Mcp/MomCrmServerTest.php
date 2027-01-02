<?php

declare(strict_types=1);

use App\Article\ArticleEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\CreateLeadTool;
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

/**
 * What the server tells a connected app it can do, by tool name.
 *
 * @param  array<string, mixed>  $answer
 * @return array<string, bool> Whether each only reads.
 */
function toolsOffered(UserEloquentModel $user, array $answer = []): array
{
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['allows_ai_apps' => true]);

    $tools = postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], [
        'Authorization' => 'Bearer '.connectAiApp($user, $answer)['access_token'],
        'Accept' => 'application/json, text/event-stream',
    ])->assertOk()->assertJsonMissingPath('result.nextCursor')->json('result.tools');

    return array_map(fn (array $annotations): bool => $annotations['readOnlyHint'] ?? false, array_column($tools, 'annotations', 'name'));
}

it('offers only tools that read, unless the person let it make changes', function (): void {
    expect(toolsOffered(UserEloquentModel::factory()->withPersonalTeam()->create()))->toHaveCount(19)->not->toContain(false);
});

it('offers every tool in one page when it may make changes, saying which do', function (): void {
    $tools = toolsOffered(UserEloquentModel::factory()->withPersonalTeam()->create(), ['can_write' => '1']);

    expect($tools)->toHaveCount(26)
        ->and(array_keys($tools, false, true))->toBe(['create_ticket', 'update_ticket', 'add_ticket_note', 'log_time', 'create_contact', 'create_lead', 'create_task']);
});

it('refuses a change from an app that only looks things up', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['allows_ai_apps' => true]);

    callAiTool(connectAiApp($user)['access_token'], 'create_lead', ['organization' => 'Harbour Dental'])->assertJsonPath('error.message', 'Tool [create_lead] not found.');

    expect(LeadEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('makes the change in the team it was connected to, whichever one is open in the browser', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $connectedTeamId = $user->current_team_id;
    TeamEloquentModel::query()->whereKey($connectedTeamId)->update(['allows_ai_apps' => true]);
    $token = connectAiApp($user, ['can_write' => '1'])['access_token'];
    $open = TeamEloquentModel::factory()->create(['owner_id' => $user->id]);
    $user->forceFill(['current_team_id' => $open->id])->save();

    callAiTool($token, 'create_lead', ['organization' => 'Harbour Dental'])->assertOk()->assertJsonPath('result.structuredContent.name', 'Harbour Dental');

    $lead = LeadEloquentModel::query()->withoutGlobalScopes()->sole();

    expect($lead->team_id)->toBe($connectedTeamId)
        ->and($user->refresh()->current_team_id)->toBe($open->id)
        ->and(auditedEvents($lead, 'created')->sole()->user_id)->toBe($user->id);
});

it('only looks things up in a suspended team', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['suspended_at' => now()]);
    letAiAppMakeChanges();

    MomCrmServer::actingAs($user)->tool(CreateLeadTool::class, ['organization' => 'Harbour Dental'])
        ->assertHasErrors(['This workspace is suspended, so nothing in it can be changed.']);
    MomCrmServer::actingAs($user)->tool(ListLeadsTool::class)->assertOk()->assertStructuredContentPath('total', 0);
});
