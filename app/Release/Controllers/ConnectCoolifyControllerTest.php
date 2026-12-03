<?php

declare(strict_types=1);

use App\Release\UpdateMethodEnum;
use App\UpdateConnection\Actions\FindUpdateConnection;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;

it('keeps the token and the application it updates', function (): void {
    Http::preventStrayRequests();
    Http::fake(['https://coolify.example.com/api/v1/applications/app-uuid' => Http::response(['name' => 'momcrm', 'build_pack' => 'dockercompose'])]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.coolify'), [
            'webhook_url' => 'https://coolify.example.com/api/v1/deploy?uuid=app-uuid&force=false',
            'token' => '1|coolify-token',
        ])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MomCRM can now update itself on Coolify.']);

    $connection = FindUpdateConnection::forMethod(UpdateMethodEnum::Coolify);
    expect($connection?->token())->toBe('1|coolify-token')
        ->and($connection?->getSettings()->toArray())->toEqual(['url' => 'https://coolify.example.com', 'application' => 'app-uuid', 'name' => 'momcrm']);
});

it('says which field to fix', function (array $input, string $field, string $message): void {
    Http::preventStrayRequests();
    Http::fake(['https://coolify.example.com/api/v1/applications/app-uuid' => Http::response([], 401)]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.update.coolify'), $input)
        ->assertSessionHasErrors([$field => $message]);

    assertDatabaseCount('update_connections', 0);
})->with([
    'not a webhook' => [['webhook_url' => 'https://coolify.example.com', 'token' => '1|token'], 'webhook_url', "That isn't a Coolify Deploy Webhook. Copy it from the application's Webhooks tab: it ends in /api/v1/deploy?uuid=…"],
    'a token Coolify refuses' => [['webhook_url' => 'https://coolify.example.com/api/v1/deploy?uuid=app-uuid', 'token' => '1|wrong'], 'token', "Coolify didn't accept this API token."],
]);

it('forbids anyone who is not a platform admin', function (): void {
    Http::preventStrayRequests();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('environment.update.coolify'), ['webhook_url' => 'https://coolify.example.com/api/v1/deploy?uuid=app-uuid', 'token' => '1|token'])
        ->assertForbidden();
});
