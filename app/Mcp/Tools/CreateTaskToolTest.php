<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\CreateTaskTool;
use App\Task\TaskEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;

beforeEach(fn () => letAiAppMakeChanges());

it('adds the task to a lead or a deal', function (string $model, string $about, string $route): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $record = $model::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(CreateTaskTool::class, [$about => $record->id, 'title' => 'Call back', 'assignee_id' => 'me', 'due_on' => '2027-01-31'])
        ->assertOk()
        ->assertStructuredContentPaths(['title' => 'Call back', 'status' => 'todo', 'priority' => 'medium', 'assignee.id' => $user->id, 'url' => route($route, $record->id)]);

    expect(TaskEloquentModel::query()->sole())->subject_id->toBe($record->id)->created_by_id->toBe($user->id);
})->with([
    'a lead' => [LeadEloquentModel::class, 'lead_id', 'leads.show'],
    'a deal' => [DealEloquentModel::class, 'deal_id', 'deals.show'],
]);

it('needs one lead or deal of the team', function (Closure $about): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    MomCrmServer::actingAs($user)->tool(CreateTaskTool::class, ['title' => 'Call back', ...$about($teamId)])->assertHasErrors();

    expect(TaskEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
})->with([
    'neither' => [fn (string $teamId): array => []],
    'both' => [fn (string $teamId): array => ['lead_id' => LeadEloquentModel::factory()->create(['team_id' => $teamId])->id, 'deal_id' => DealEloquentModel::factory()->create(['team_id' => $teamId])->id]],
    "another team's lead" => [fn (string $teamId): array => ['lead_id' => LeadEloquentModel::factory()->create()->id]],
    "another team's deal" => [fn (string $teamId): array => ['deal_id' => DealEloquentModel::factory()->create()->id]],
]);

it("keeps to the team's access rules", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['lead'], 'actions' => ['update']]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($member)->tool(CreateTaskTool::class, ['lead_id' => $lead->id, 'title' => 'Call back'])->assertHasErrors();

    expect(TaskEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
