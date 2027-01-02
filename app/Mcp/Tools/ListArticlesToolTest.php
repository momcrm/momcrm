<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\ArticleCategory\ArticleCategoryEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListArticlesTool;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;

it('finds articles by what they say', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $article = ArticleEloquentModel::factory()->published()->create(['team_id' => $teamId, 'title' => 'Printers', 'body_text' => 'Hold the reset button for ten seconds.']);
    ArticleEloquentModel::factory()->published()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListArticlesTool::class, ['query' => 'reset button'])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 1, 'articles.0.id' => $article->id, 'articles.0.title' => 'Printers'])
        ->assertDontSee('ten seconds');
});

it('includes the categories under the one asked for', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $network = ArticleCategoryEloquentModel::factory()->create(['team_id' => $teamId]);
    $routers = ArticleCategoryEloquentModel::factory()->create(['team_id' => $teamId, 'parent_id' => $network->id]);
    $article = ArticleEloquentModel::factory()->create(['team_id' => $teamId, 'category_id' => $routers->id]);
    ArticleEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListArticlesTool::class, ['category_id' => $network->id])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 1, 'articles.0.id' => $article->id]);
});

it('finds nothing in a category the team does not have', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    ArticleEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(ListArticlesTool::class, ['category_id' => ArticleCategoryEloquentModel::factory()->create()->id])
        ->assertOk()
        ->assertStructuredContentPath('total', 0);
});

it('leaves out articles the person may not read', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: (string) $owner->current_team_id, userId: $member->id);
    ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::Confidential)->create(['team_id' => $owner->current_team_id]);

    MomCrmServer::actingAs($member)->tool(ListArticlesTool::class)->assertOk()->assertStructuredContentPath('total', 0);
    MomCrmServer::actingAs($owner)->tool(ListArticlesTool::class)->assertOk()->assertStructuredContentPath('total', 1);
});
