<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Auth\AuthSession;
use App\Environment\EnvironmentFile;
use App\UpdateConnection\UpdateConnectionEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    withSession(confirmedIdentity());
    temporaryEnvironmentFile("APP_KEY=base64:secret\nMAIL_PASSWORD=hunter2\n");
});

it('reveals a secret, uncached', function (): void {
    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->postJson(route('environment.variables.reveal', 'MAIL_PASSWORD'))
        ->assertOk()
        ->assertExactJson(['value' => 'hunter2'])
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('never reveals the app key', function (): void {
    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->postJson(route('environment.variables.reveal', 'APP_KEY'))
        ->assertForbidden()
        ->assertJsonMissing(['value' => 'base64:secret']);
});

it('forbids anyone who is not a platform admin', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->postJson(route('environment.variables.reveal', 'MAIL_PASSWORD'))
        ->assertForbidden()
        ->assertJsonMissing(['value' => 'hunter2']);
});

it('says when the host never sends a value back', function (): void {
    unlink(app(EnvironmentFile::class)->path);
    UpdateConnectionEloquentModel::factory()->coolify()->create();
    Http::preventStrayRequests();
    Http::fake(['https://coolify.example.com/api/v1/applications/app-uuid/envs' => Http::response([
        ['uuid' => 'env-1', 'key' => 'LICENCE_KEY', 'is_preview' => false, 'is_shown_once' => true],
    ])]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->postJson(route('environment.variables.reveal', 'LICENCE_KEY'))
        ->assertStatus(502)
        ->assertJson(['message' => 'LICENCE_KEY is write-only: the host never sends its value back.']);
});

it('records who revealed a secret, and nothing for a refused reveal', function (): void {
    $admin = UserEloquentModel::factory()->platformAdmin()->create();

    actingAs($admin)->postJson(route('environment.variables.reveal', 'MAIL_PASSWORD'))->assertOk();
    actingAs($admin)->postJson(route('environment.variables.reveal', 'APP_KEY'))->assertForbidden();

    $activity = ActivityEloquentModel::query()->where('type', 'environment_variable_revealed')->sole();

    expect($activity->user_id)->toBe($admin->id)
        ->and($activity->details)->toEqual(['fields' => ['MAIL_PASSWORD']]);
});

it("reveals nothing until whoever asks confirmed it's them", function (): void {
    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => 0])
        ->postJson(route('environment.variables.reveal', 'MAIL_PASSWORD'))
        ->assertStatus(423)
        ->assertJsonMissing(['value' => 'hunter2']);
});
