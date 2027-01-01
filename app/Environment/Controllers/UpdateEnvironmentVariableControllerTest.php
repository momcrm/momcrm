<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Auth\AuthSession;
use App\Environment\EnvironmentFile;
use App\UpdateConnection\UpdateConnectionEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    withSession(confirmedIdentity());
    $this->file = temporaryEnvironmentFile("APP_KEY=base64:secret\nMAIL_HOST=smtp.example.com\nMAIL_PASSWORD=hunter2\n");
});

it('rewrites only the variable\'s line', function (): void {
    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->patch(route('environment.variables.update', 'MAIL_PASSWORD'), ['value' => 'correct horse'])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MAIL_PASSWORD saved. Apply the environment for it to take effect.']);

    expect(file_get_contents($this->file->path))
        ->toBe("APP_KEY=base64:secret\nMAIL_HOST=smtp.example.com\nMAIL_PASSWORD=\"correct horse\"\n");
});

it('never changes the app key, and 404s for a missing variable', function (): void {
    $admin = UserEloquentModel::factory()->platformAdmin()->create();

    actingAs($admin)->patch(route('environment.variables.update', 'APP_KEY'), ['value' => 'x'])->assertForbidden();
    actingAs($admin)->patch(route('environment.variables.update', 'MISSING'), ['value' => 'x'])->assertNotFound();

    expect($this->file->get('APP_KEY'))->toBe('base64:secret');
});

it('forbids anyone who is not a platform admin, before saying whether a variable exists', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)->patch(route('environment.variables.update', 'MAIL_HOST'), ['value' => 'x'])->assertForbidden();
    actingAs($owner)->patch(route('environment.variables.update', 'MISSING'), ['value' => 'x'])->assertForbidden();

    expect($this->file->get('MAIL_HOST'))->toBe('smtp.example.com');
});

it('saves the value on the connected host when there is no .env', function (): void {
    unlink($this->file->path);
    UpdateConnectionEloquentModel::factory()->coolify()->create();
    Http::preventStrayRequests();
    Http::fake(['https://coolify.example.com/api/v1/applications/app-uuid/envs' => Http::sequence()
        ->push([['uuid' => 'env-1', 'key' => 'MAIL_HOST', 'value' => 'smtp.example.com', 'is_preview' => false]])
        ->push(['uuid' => 'env-1'], 201)]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->patch(route('environment.variables.update', 'MAIL_HOST'), ['value' => 'smtp.acme.test'])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MAIL_HOST saved. Apply the environment for it to take effect.']);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH' && $request['value'] === 'smtp.acme.test');
});

it('says why the host refused the change', function (): void {
    unlink($this->file->path);
    UpdateConnectionEloquentModel::factory()->coolify()->create();
    Http::preventStrayRequests();
    Http::fake(['https://coolify.example.com/api/v1/applications/app-uuid/envs' => Http::sequence()
        ->push([['uuid' => 'env-1', 'key' => 'MAIL_HOST', 'value' => 'smtp.example.com', 'is_preview' => false]])
        ->push(['message' => 'Forbidden.'], 403)]);

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->patch(route('environment.variables.update', 'MAIL_HOST'), ['value' => 'smtp.acme.test'])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => "Coolify refused MomCRM's API token. Coolify said: \"Forbidden.\" Editing variables needs the read, read:sensitive, write, delete and deploy permissions, and Coolify's Settings → Advanced must turn API access on and allow MomCRM's server's IP address."]);
});

it('records who changed the variable, without its value', function (): void {
    $admin = UserEloquentModel::factory()->platformAdmin()->create();

    actingAs($admin)->patch(route('environment.variables.update', 'MAIL_PASSWORD'), ['value' => 'correct horse']);

    $activity = ActivityEloquentModel::query()->where('type', 'environment_variable_changed')->sole();

    expect($activity->user_id)->toBe($admin->id)
        ->and($activity->details)->toEqual(['fields' => ['MAIL_PASSWORD']]);
});

it("changes nothing until whoever asks confirmed it's them", function (): void {
    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => 0])
        ->from(route('environment.edit'))
        ->patch(route('environment.variables.update', 'MAIL_HOST'), ['value' => 'thief.example'])
        ->assertRedirect(route('password.confirm'));

    expect(app(EnvironmentFile::class)->get('MAIL_HOST'))->not->toBe('thief.example');
});
