<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\TeamUser\TeamRoleEnum;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\actingAs;

it('shows an article with its body and author', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Jane Doe']);
    $article = ArticleEloquentModel::factory()->published()->create(['team_id' => $user->current_team_id, 'author_id' => $user->id, 'body' => '<p>Turn it off and on.</p>']);

    actingAs($user)
        ->get(route('articles.show', $article->id))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('articles/show')
            ->where('article.body', '<p>Turn it off and on.</p>')
            ->where('article.author_name', 'Jane Doe')
            ->where('article.status', 'published')
            ->where('can.update', true)
            ->where('can.delete', true));
});

it("returns not found for an article above the person's role, or another team's", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Admin)->create();
    $secret = ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::StrictlyConfidential)->create(['team_id' => $owner->current_team_id]);

    actingAs($admin)->get(route('articles.show', $secret->id))->assertNotFound();
    actingAs($owner)->get(route('articles.show', $secret->id))->assertOk();
    actingAs($owner)->get(route('articles.show', ArticleEloquentModel::factory()->create()->id))->assertNotFound();
});

it("shows the team's own fields on the article and the records that link to it", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    $vendor = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Article)->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $article = ArticleEloquentModel::factory()->create([...$team, 'custom_fields' => [$vendor->id => $customer->id]]);
    $runbook = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Ticket)->linkingTo(CustomFieldRelationEnum::Article)->create([...$team, 'name' => 'Runbook']);
    TicketEloquentModel::factory()->create([...$team, 'number' => 12, 'title' => 'Printer offline', 'custom_fields' => [$runbook->id => $article->id]]);

    actingAs($user)
        ->get(route('articles.show', $article->id))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where("article.custom_fields.{$vendor->id}", $customer->id)
            ->where('customFieldLabels', [$customer->id => 'Acme'])
            ->has('linkedRecords', 1)
            ->where('linkedRecords.0.source', 'Tickets')
            ->where('linkedRecords.0.field', 'Runbook')
            ->where('linkedRecords.0.records.0.title', '#12 Printer offline'));
});
