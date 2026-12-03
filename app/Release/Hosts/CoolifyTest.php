<?php

declare(strict_types=1);

use App\Release\Exceptions\CouldNotUpdate;
use App\Release\Hosts\Coolify;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const COOLIFY_APPLICATION_URL = 'https://coolify.example.com/api/v1/applications/app-uuid';

const COOLIFY_DEPLOY_URL = 'https://coolify.example.com/api/v1/deploy?uuid=app-uuid&force=false';

it('reads Coolify\'s address and the application from the Deploy Webhook', function (string $webhook, string $url): void {
    expect(Coolify::fromWebhook($webhook))->toBe(['url' => $url, 'application' => 'app-uuid']);
})->with([
    'its own domain' => ['https://coolify.example.com/api/v1/deploy?uuid=app-uuid&force=false', 'https://coolify.example.com'],
    'a port and a path' => ['http://203.0.113.5:8000/coolify/api/v1/deploy?uuid=app-uuid', 'http://203.0.113.5:8000/coolify'],
]);

it('refuses an address that is not a Deploy Webhook', function (string $webhook): void {
    expect(fn () => Coolify::fromWebhook($webhook))->toThrow(CouldNotUpdate::class, "That isn't a Coolify Deploy Webhook.");
})->with([
    'no application' => ['https://coolify.example.com/api/v1/deploy'],
    'another endpoint' => ['https://coolify.example.com/api/v1/applications?uuid=app-uuid'],
    'not a web address' => ['file:///api/v1/deploy?uuid=app-uuid'],
]);

it('points an application built from the repository at the release tag, then deploys it', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        COOLIFY_APPLICATION_URL => Http::sequence()
            ->push(['name' => 'momcrm', 'build_pack' => 'dockercompose', 'git_repository' => 'https://github.com/momcrm/momcrm.git'])
            ->push(['uuid' => 'app-uuid']),
        COOLIFY_DEPLOY_URL => Http::response(['deployments' => [['deployment_uuid' => 'deployment-1']]]),
    ]);

    Coolify::update('https://coolify.example.com', 'app-uuid', '1|token', '0.4.0');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'GET' && $request->hasHeader('Authorization', 'Bearer 1|token'),
        fn (Request $request): bool => $request->method() === 'PATCH' && $request->data() === ['git_branch' => 'v0.4.0'],
        fn (Request $request): bool => $request->method() === 'POST' && $request->url() === COOLIFY_DEPLOY_URL,
    ]);
});

it('never points an application built from something else at a release', function (array $application): void {
    Http::preventStrayRequests();
    Http::fake([COOLIFY_APPLICATION_URL => Http::response(['name' => 'momcrm', ...$application])]);

    expect(fn () => Coolify::update('https://coolify.example.com', 'app-uuid', '1|token', '0.4.0'))
        ->toThrow(CouldNotUpdate::class, "This Coolify application isn't built from momcrm/momcrm");

    Http::assertSentCount(1);
})->with([
    'a private deploy repository' => [['build_pack' => 'dockerfile', 'git_repository' => 'momcrm/hosted']],
    'a fork' => [['build_pack' => 'dockercompose', 'git_repository' => 'git@github.com:someone/momcrm.git']],
    'another image' => [['build_pack' => Coolify::DOCKER_IMAGE, 'docker_registry_image_name' => 'ghcr.io/momcrm/hosted']],
]);

it('gives an application that runs the published image the release\'s image tag', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        COOLIFY_APPLICATION_URL => Http::sequence()
            ->push(['name' => 'momcrm', 'build_pack' => Coolify::DOCKER_IMAGE, 'docker_registry_image_name' => 'ghcr.io/momcrm/momcrm'])
            ->push(['uuid' => 'app-uuid']),
        COOLIFY_DEPLOY_URL => Http::response(['deployments' => []]),
    ]);

    Coolify::update('https://coolify.example.com', 'app-uuid', '1|token', '0.4.0');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH' && $request->data() === ['docker_registry_image_tag' => '0.4.0']);
});

it('says what Coolify refused', function (int $status, string $message): void {
    Http::preventStrayRequests();
    Http::fake([COOLIFY_APPLICATION_URL => Http::response([], $status)]);

    expect(fn () => Coolify::inspect('https://coolify.example.com', 'app-uuid', '1|token'))->toThrow(CouldNotUpdate::class, $message);
})->with([
    'a wrong token' => [401, "Coolify didn't accept this API token."],
    'missing permissions' => [403, 'Coolify refused this API token. The token needs the read, write and deploy permissions'],
    'an unknown application' => [404, "Coolify has no application with this webhook's id."],
]);

it('passes on the reason Coolify gave for refusing', function (string $reason): void {
    Http::preventStrayRequests();
    Http::fake([COOLIFY_APPLICATION_URL => Http::response(['success' => false, 'message' => $reason], 403)]);

    expect(fn () => Coolify::inspect('https://coolify.example.com', 'app-uuid', '1|token'))
        ->toThrow(CouldNotUpdate::class, "Coolify refused this API token. Coolify said: \"{$reason}\" The token needs");
})->with([
    'the IP allowlist' => ['You are not allowed to access the API.'],
    'API access off' => ['API is disabled.'],
    'a missing permission' => ['Missing required permissions: read'],
]);
