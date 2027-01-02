<?php

declare(strict_types=1);

use App\ArticleCategory\ArticleCategoryEloquentModel;
use App\Choice\ChoiceEloquentModel;
use App\Group\GroupEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetWorkspaceTool;
use App\User\UserEloquentModel;
use Illuminate\Testing\Fluent\AssertableJson;

it("gives the team's own lists and ids, and nobody else's", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Sam Lee']);
    $group = GroupEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Field crew']);
    $category = ArticleCategoryEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Networking']);
    ArticleCategoryEloquentModel::factory()->create();
    UserEloquentModel::factory()->withPersonalTeam()->create();

    $open = ChoiceEloquentModel::query()->withoutGlobalScopes()
        ->where('team_id', $user->current_team_id)->where('list', 'ticket_status')->where('category', 'open')->where('is_default', true)->sole();

    MomCrmServer::actingAs($user)->tool(GetWorkspaceTool::class)
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('team.id', $user->current_team_id)
            ->where('you_work_for', ['id' => $user->id, 'name' => 'Sam Lee'])
            ->where('members', [['id' => $user->id, 'name' => 'Sam Lee']])
            ->where('groups', [['id' => $group->id, 'name' => 'Field crew']])
            ->where('ticket_statuses', fn ($statuses): bool => collect($statuses)->contains(['id' => $open->id, 'name' => $open->name, 'category' => 'open', 'is_default' => true]))
            ->has('ticket_priorities.0.id')
            ->has('lead_statuses.0.id')
            ->has('deal_statuses.0.id')
            ->where('article_categories', [['id' => $category->id, 'name' => 'Networking']])
            ->etc());
});
