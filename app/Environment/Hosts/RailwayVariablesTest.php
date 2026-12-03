<?php

declare(strict_types=1);

use App\Environment\Exceptions\CouldNotReachHost;
use App\Environment\Hosts\RailwayVariables;
use App\Release\Hosts\Railway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function railwayVariables(): RailwayVariables
{
    return new RailwayVariables(token: 'project-token', serviceId: 'service-0', name: 'momcrm');
}

/**
 * @return array<string, mixed>
 */
function railwayProjectToken(): array
{
    return ['data' => ['projectToken' => ['projectId' => 'project-1', 'environmentId' => 'env-1']]];
}

it('lists the service\'s variables as written, without the ones Railway adds', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::sequence()
        ->push(railwayProjectToken())
        ->push(['data' => ['variables' => [
            'APP_NAME' => 'MomCRM',
            'DB_HOST' => '${{MySQL.MYSQLHOST}}',
            'RAILWAY_PUBLIC_DOMAIN' => 'momcrm.up.railway.app',
        ]]])]);

    expect(railwayVariables()->variables())->toBe([
        ['key' => 'APP_NAME', 'value' => 'MomCRM'],
        ['key' => 'DB_HOST', 'value' => '${{MySQL.MYSQLHOST}}'],
    ]);

    Http::assertSent(fn (Request $request): bool => str_contains((string) $request['query'], 'unrendered: true')
        && (array) $request['variables'] === ['projectId' => 'project-1', 'environmentId' => 'env-1', 'serviceId' => 'service-0']);
});

it('saves a variable without deploying, and removes one', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::sequence()
        ->push(railwayProjectToken())
        ->push(['data' => ['variableUpsert' => true]])
        ->push(['data' => ['variableDelete' => true]])]);

    $variables = railwayVariables();
    $variables->set('APP_NAME', 'Acme');
    $variables->unset('MAIL_FROM_NAME');

    Http::assertSent(fn (Request $request): bool => str_contains((string) $request['query'], 'variableUpsert')
        && (array) $request['variables'] === ['input' => ['projectId' => 'project-1', 'environmentId' => 'env-1', 'serviceId' => 'service-0', 'name' => 'APP_NAME', 'value' => 'Acme', 'skipDeploys' => true]]);
    Http::assertSent(fn (Request $request): bool => str_contains((string) $request['query'], 'variableDelete')
        && (array) $request['variables'] === ['input' => ['projectId' => 'project-1', 'environmentId' => 'env-1', 'serviceId' => 'service-0', 'name' => 'MAIL_FROM_NAME']]);
});

it('applies the variables by deploying every MomCRM service', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::sequence()
        ->push(railwayEnvironment(['MomCRM' => 'ghcr.io/momcrm/momcrm:0.4.0', 'Worker' => 'ghcr.io/momcrm/momcrm:0.4.0', 'MySQL' => 'mysql:8.4']))
        ->push(['data' => ['serviceInstanceDeployV2' => 'deployment-1']])
        ->push(['data' => ['serviceInstanceDeployV2' => 'deployment-2']])]);

    expect(railwayVariables()->apply())->toBe('Railway is redeploying MomCRM, Worker with the new values.');

    Http::assertSentCount(3);
    Http::assertNotSent(fn (Request $request): bool => str_contains((string) $request['query'], 'serviceInstanceUpdate'));
});

it('passes on why Railway refused', function (): void {
    Http::preventStrayRequests();
    Http::fake([Railway::API => Http::response(['errors' => [['message' => 'Not Authorized']]])]);

    expect(fn () => railwayVariables()->variables())->toThrow(CouldNotReachHost::class, "Railway didn't accept this token.");
});
