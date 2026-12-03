<?php

declare(strict_types=1);

use App\Release\Exceptions\CouldNotUpdate;
use App\Release\Hosts\Railway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Railway's answer to the projectToken query, for an environment running
 * these services.
 *
 * @param  array<string, ?string>  $images  Each service's image, by name.
 * @return array<string, mixed>
 */
function railwayEnvironment(array $images, string $environmentId = 'env-1'): array
{
    $edges = [];

    foreach (array_keys($images) as $index => $name) {
        $edges[] = ['node' => ['serviceId' => "service-{$index}", 'serviceName' => $name, 'source' => $images[$name] === null ? null : ['image' => $images[$name]]]];
    }

    return ['data' => ['projectToken' => [
        'project' => ['name' => 'momcrm'],
        'environment' => ['id' => $environmentId, 'name' => 'production', 'serviceInstances' => ['edges' => $edges]],
    ]]];
}

it('finds the services that run MomCRM in the token\'s environment', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::response(railwayEnvironment([
        'MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0',
        'Worker' => 'ghcr.io/momcrm/momcrm:0.3.0',
        'MySQL' => 'mysql:8.4',
        'Bucket' => null,
    ]))]);

    expect(Railway::inspect('project-token'))->toBe([
        'project' => 'momcrm',
        'environment' => 'production',
        'environment_id' => 'env-1',
        'services' => [['id' => 'service-0', 'name' => 'MomCRM'], ['id' => 'service-1', 'name' => 'Worker']],
    ]);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Project-Access-Token', 'project-token'));
});

it('moves every MomCRM service to the new image, then deploys each', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::sequence()
        ->push(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0', 'Scheduler' => 'ghcr.io/momcrm/momcrm:0.3.0', 'MySQL' => 'mysql:8.4']))
        ->push(['data' => ['serviceInstanceUpdate' => true]])
        ->push(['data' => ['serviceInstanceUpdate' => true]])
        ->push(['data' => ['serviceInstanceDeployV2' => 'deployment-1']])
        ->push(['data' => ['serviceInstanceDeployV2' => 'deployment-2']])]);

    expect(Railway::update('project-token', '0.4.0'))->toBe(['MomCRM', 'Scheduler']);

    $calls = Http::recorded()->map(fn (array $call): array => [
        str_contains($call[0]['query'], 'serviceInstanceUpdate') ? 'update' : (str_contains($call[0]['query'], 'serviceInstanceDeployV2') ? 'deploy' : 'inspect'),
        (array) $call[0]['variables'],
    ])->all();

    expect($calls)->toEqual([
        ['inspect', []],
        ['update', ['serviceId' => 'service-0', 'environmentId' => 'env-1', 'image' => 'ghcr.io/momcrm/momcrm:0.4.0']],
        ['update', ['serviceId' => 'service-1', 'environmentId' => 'env-1', 'image' => 'ghcr.io/momcrm/momcrm:0.4.0']],
        ['deploy', ['serviceId' => 'service-0', 'environmentId' => 'env-1']],
        ['deploy', ['serviceId' => 'service-1', 'environmentId' => 'env-1']],
    ]);
});

it('refuses a token Railway does not accept', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::response(['errors' => [['message' => 'Not Authorized']], 'data' => null])]);

    expect(fn () => Railway::inspect('wrong'))->toThrow(
        CouldNotUpdate::class,
        "Railway didn't accept this token. Use a project token, made in the project's Settings → Tokens.",
    );
});

it('refuses a token for another environment than the one MomCRM runs in', function (): void {
    config()->set('app.railway_environment_id', 'env-1');
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::response(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.3.0'], environmentId: 'env-2'))]);

    expect(fn () => Railway::inspect('staging-token'))->toThrow(
        CouldNotUpdate::class,
        'This token is for the production environment, not the one MomCRM runs in. Make a token for this environment.',
    );
});

it('refuses an environment where no service runs MomCRM\'s image', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::response(railwayEnvironment(['MomCRM' => null, 'MySQL' => 'mysql:8.4']))]);

    expect(fn () => Railway::inspect('project-token'))->toThrow(CouldNotUpdate::class, 'No service in the production environment runs ghcr.io/momcrm/momcrm');
});
