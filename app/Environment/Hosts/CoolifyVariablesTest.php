<?php

declare(strict_types=1);

use App\Environment\Exceptions\CouldNotReachHost;
use App\Environment\Hosts\CoolifyVariables;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const COOLIFY_ENVS_URL = 'https://coolify.example.com/api/v1/applications/app-uuid/envs';

function coolifyVariables(): CoolifyVariables
{
    return new CoolifyVariables(url: 'https://coolify.example.com', application: 'app-uuid', token: '1|token', name: 'momcrm');
}

/**
 * @return array<string, mixed>
 */
function coolifyVariable(string $uuid, string $key, ?string $value, bool $isPreview = false, bool $isShownOnce = false): array
{
    return array_filter(
        ['uuid' => $uuid, 'key' => $key, 'value' => $value, 'is_preview' => $isPreview, 'is_shown_once' => $isShownOnce],
        fn (mixed $field): bool => $field !== null,
    );
}

it('lists the application\'s variables, leaving out preview deployments\' copies', function (): void {
    Http::preventStrayRequests();
    Http::fake([COOLIFY_ENVS_URL => Http::response([
        coolifyVariable('env-1', 'APP_NAME', 'MomCRM'),
        coolifyVariable('env-2', 'APP_NAME', 'MomCRM preview', isPreview: true),
        coolifyVariable('env-3', 'MAIL_PASSWORD', 'hunter2'),
        coolifyVariable('env-4', 'LICENCE', null, isShownOnce: true),
    ])]);

    expect(coolifyVariables()->variables())->toBe([
        ['key' => 'APP_NAME', 'value' => 'MomCRM'],
        ['key' => 'MAIL_PASSWORD', 'value' => 'hunter2'],
        ['key' => 'LICENCE', 'value' => null],
    ]);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer 1|token'));
});

it('asks for the read:sensitive permission when Coolify leaves the values out', function (): void {
    Http::preventStrayRequests();
    Http::fake([COOLIFY_ENVS_URL => Http::response([coolifyVariable('env-1', 'APP_NAME', null)])]);

    expect(fn () => coolifyVariables()->variables())->toThrow(CouldNotReachHost::class, 'read:sensitive');
});

it('changes a variable it has and adds one it hasn\'t', function (): void {
    Http::preventStrayRequests();
    Http::fake([COOLIFY_ENVS_URL => Http::sequence()
        ->push([coolifyVariable('env-1', 'APP_NAME', 'MomCRM')])
        ->push(['uuid' => 'env-1'], 201)
        ->push([coolifyVariable('env-1', 'APP_NAME', 'Acme')])
        ->push(['uuid' => 'env-2'], 201)]);

    $variables = coolifyVariables();
    $variables->set('APP_NAME', 'Acme');
    $variables->set('MAIL_FROM_NAME', "Acme\nSupport");

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->data() === ['key' => 'APP_NAME', 'value' => 'Acme', 'is_preview' => false, 'is_multiline' => false]);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->data() === ['key' => 'MAIL_FROM_NAME', 'value' => "Acme\nSupport", 'is_preview' => false, 'is_multiline' => true]);
});

it('removes a variable by its id', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        COOLIFY_ENVS_URL => Http::response([coolifyVariable('env-1', 'APP_NAME', 'MomCRM')]),
        COOLIFY_ENVS_URL.'/env-1' => Http::response(['message' => 'Environment variable deleted.']),
    ]);

    coolifyVariables()->unset('APP_NAME');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE' && $request->url() === COOLIFY_ENVS_URL.'/env-1');
});

it('applies the variables by deploying the application', function (): void {
    Http::preventStrayRequests();
    Http::fake(['https://coolify.example.com/api/v1/deploy?uuid=app-uuid&force=false' => Http::response(['deployments' => []])]);

    expect(coolifyVariables()->apply())->toBe('Coolify is redeploying MomCRM with the new values. It restarts in a few minutes.');
});

it('says which permissions the token is missing', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        COOLIFY_ENVS_URL => Http::response([coolifyVariable('env-1', 'APP_NAME', 'MomCRM')]),
        COOLIFY_ENVS_URL.'/env-1' => Http::response(['message' => 'Missing required permissions: delete'], 403),
    ]);

    expect(fn () => coolifyVariables()->unset('APP_NAME'))
        ->toThrow(CouldNotReachHost::class, 'Coolify refused MomCRM\'s API token. Coolify said: "Missing required permissions: delete" Editing variables needs the read, read:sensitive, write, delete and deploy permissions');
});
