<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetArticleTool;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;

it('gives the text of the article without its formatting', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $article = ArticleEloquentModel::factory()->published()->create(['team_id' => $teamId, 'body' => '<p>Hold the <b>reset</b> button.</p>', 'body_text' => 'Hold the reset button.']);

    MomCrmServer::actingAs($user)->tool(GetArticleTool::class, ['id' => $article->id])
        ->assertOk()
        ->assertStructuredContentPaths(['text' => 'Hold the reset button.', 'is_text_cut_short' => false, 'classification' => 'internal']);
});

it('says when a long article was cut short', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $article = ArticleEloquentModel::factory()->create(['team_id' => $teamId, 'body_text' => str_repeat('a', 50_001)]);

    MomCrmServer::actingAs($user)->tool(GetArticleTool::class, ['id' => $article->id])
        ->assertOk()
        ->assertStructuredContentPaths(['text' => str_repeat('a', 50_000), 'is_text_cut_short' => true]);
});

it('gives nothing of an article the person may not read', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: (string) $owner->current_team_id, userId: $member->id);
    $article = ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::Confidential)->create(['team_id' => $owner->current_team_id]);

    MomCrmServer::actingAs($member)->tool(GetArticleTool::class, ['id' => $article->id])
        ->assertHasErrors(["There is no such article in this team, or this person can't read it."]);
});
