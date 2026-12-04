<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\ArticleCategory\ArticleCategoryEloquentModel;
use App\Choice\ChoiceEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

/**
 * @return array<string, string>
 */
function articleForm(array $overrides = []): array
{
    return [
        'title' => 'Reset a router',
        'summary' => 'When the internet drops',
        'body' => '<h2>Steps</h2><p>Hold <strong>reset</strong>.</p>',
        'classification' => 'internal',
        'status' => 'draft',
        ...$overrides,
    ];
}

it('saves the editor, keeping the body as sanitised HTML and plain text', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->from(route('articles.edit', $article->id))
        ->put(route('articles.update', $article->id), articleForm(['body' => '<h2>Steps</h2><p onclick="steal()">Hold <strong>reset</strong>.</p><script>steal()</script>']))
        ->assertRedirectToRoute('articles.edit', $article->id);

    expect($article->refresh())
        ->title->toBe('Reset a router')
        ->summary->toBe('When the internet drops')
        ->body->toBe('<h2>Steps</h2><p>Hold <strong>reset</strong>.</p>')
        ->body_text->toBe("Steps\nHold reset.")
        ->status->toBe('draft')
        ->published_at->toBeNull();
});

it('remembers when an article was first published', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    $this->travelTo('2026-11-20 09:00');
    actingAs($user)->put(route('articles.update', $article->id), articleForm(['status' => 'published']));

    $this->travelTo('2026-11-21 09:00');
    actingAs($user)->put(route('articles.update', $article->id), articleForm(['status' => 'published', 'title' => 'Reset any router']));

    expect($article->refresh())
        ->status->toBe('published')
        ->published_at->toDateTimeString()->toBe('2026-11-20 09:00:00');
});

it('stores an empty body as nothing', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->put(route('articles.update', $article->id), articleForm(['body' => '<p></p>']));

    expect($article->refresh())->body->toBeNull()->body_text->toBeNull();
});

it("won't let a member raise an article above what they can read", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Member)->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->put(route('articles.update', $article->id), articleForm(['classification' => 'strictly_confidential']))
        ->assertSessionHasErrors('classification');

    expect($article->refresh()->classification)->toBe('internal');
});

it("returns not found for an article the person can't read", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Member)->create();
    $article = ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::Confidential)->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->put(route('articles.update', $article->id), articleForm())->assertNotFound();
});

it('files the article, labels it and sets its next review, with no new version', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $category = ArticleCategoryEloquentModel::factory()->create($team);
    $label = ChoiceEloquentModel::factory()->label()->create($team);
    $article = ArticleEloquentModel::factory()->published()->create([
        ...$team, 'version_major' => 1, 'title' => 'Reset a router', 'summary' => 'When the internet drops', 'body' => '<h2>Steps</h2><p>Hold <strong>reset</strong>.</p>',
    ]);

    actingAs($user)
        ->put(route('articles.update', $article->id), articleForm(['status' => 'published', 'category_id' => $category->id, 'label_ids' => [$label->id], 'next_review_on' => '2027-01-31']))
        ->assertSessionDoesntHaveErrors();

    expect($article->refresh())
        ->category_id->toBe($category->id)
        ->next_review_on->toBe('2027-01-31')
        ->version_minor->toBe(0)
        ->and($article->labels()->pluck('choices.id')->all())->toBe([$label->id]);

    actingAs($user)->put(route('articles.update', $article->id), articleForm(['status' => 'published', 'label_ids' => [], 'labels_sent' => '1']));

    expect($article->labels()->count())->toBe(0);
});

it("won't file an article in another team's category", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->put(route('articles.update', $article->id), articleForm(['category_id' => ArticleCategoryEloquentModel::factory()->create()->id]))
        ->assertSessionHasErrors(['category_id' => 'Choose one of your categories.']);
});

it("saves the team's own fields, keeping the ones not sent, with no new version", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $kept = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Article)->create($team);
    $set = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Article)->create($team);
    $article = ArticleEloquentModel::factory()->published()->create([
        ...$team, 'version_major' => 1, 'title' => 'Reset a router', 'summary' => 'When the internet drops', 'body' => '<h2>Steps</h2><p>Hold <strong>reset</strong>.</p>',
        'custom_fields' => [$kept->id => 'kept'],
    ]);

    actingAs($user)
        ->put(route('articles.update', $article->id), articleForm(['status' => 'published', 'custom_fields' => [$set->id => 'new']]))
        ->assertSessionDoesntHaveErrors();

    expect($article->refresh())
        ->custom_fields->toEqual([$kept->id => 'kept', $set->id => 'new'])
        ->version_minor->toBe(0);
});

it("won't link an article to another article above the person's role", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $seeAlso = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Article)->linkingTo(CustomFieldRelationEnum::Article)->create($team);
    $article = ArticleEloquentModel::factory()->create($team);
    $secret = ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::Confidential)->create($team);

    actingAs($member)
        ->put(route('articles.update', $article->id), articleForm(['custom_fields' => [$seeAlso->id => $secret->id]]))
        ->assertSessionHasErrors("custom_fields.{$seeAlso->id}");

    expect($article->refresh()->custom_fields)->toBeNull();

    actingAs($owner)
        ->put(route('articles.update', $article->id), articleForm(['custom_fields' => [$seeAlso->id => $secret->id]]))
        ->assertSessionDoesntHaveErrors();

    expect($article->refresh()->custom_fields)->toEqual([$seeAlso->id => $secret->id]);
});
