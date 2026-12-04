<?php

declare(strict_types=1);

use App\Article\Actions\StoreArticleImage;
use App\Article\Article;
use App\Article\ArticleEloquentModel;
use App\Attachment\AttachmentEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

it('deletes an article and returns to the list', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->delete(route('articles.destroy', $article->id))->assertRedirectToRoute('articles.index');

    expect(ArticleEloquentModel::query()->exists())->toBeFalse();
});

it("returns to its company's articles tab when deleted from there, from the first page", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);

    actingAs($user)
        ->from(route('customers.articles', ['customer' => $customer->id, 'search' => 'wifi', 'page' => 2]))
        ->delete(route('articles.destroy', $article->id))
        ->assertRedirect(route('customers.articles', ['customer' => $customer->id, 'search' => 'wifi']));

    expect(ArticleEloquentModel::query()->exists())->toBeFalse();
});

it("returns to the knowledge base when a company's article is deleted from anywhere but its company's tab", function (string $from): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $otherCustomer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);
    $previous = match ($from) {
        'its own page' => route('articles.show', $article->id),
        "another company's tab" => route('customers.articles', $otherCustomer->id),
    };

    actingAs($user)->from($previous)->delete(route('articles.destroy', $article->id))->assertRedirectToRoute('articles.index');
})->with(['its own page', "another company's tab"]);

it('never redirects to another site', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);

    actingAs($user)
        ->from("https://evil.example/customers/{$customer->id}/articles?search=wifi")
        ->delete(route('articles.destroy', $article->id))
        ->assertRedirect(route('customers.articles', ['customer' => $customer->id, 'search' => 'wifi']));
});

it('leaves deleting to owners and admins by default', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Member)->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->delete(route('articles.destroy', $article->id))->assertForbidden();

    expect(ArticleEloquentModel::query()->exists())->toBeTrue();
});

it("deletes the article's pictures with it", function (): void {
    Storage::fake('local');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $article = ArticleEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $image = StoreArticleImage::for(UploadedFile::fake()->image('lights.png'), Article::fromEloquentModel($article), $user->id);

    actingAs($user)->delete(route('articles.destroy', $article->id));

    expect(AttachmentEloquentModel::query()->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($image->getPath()->toString());
});
