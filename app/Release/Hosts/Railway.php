<?php

declare(strict_types=1);

namespace App\Release\Hosts;

use App\Release\Exceptions\CouldNotUpdate;
use App\Release\ReleaseImage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Updates MomCRM on Railway through its public API, with a project token: every
 * service in the token's environment that runs MomCRM's image is moved to the
 * new release's image and deployed. A project token reaches one environment
 * of one project and nothing else in the account. The site's pre-deploy
 * command updates the database before the new version takes requests, and the
 * worker and the scheduler wait for it.
 */
final readonly class Railway
{
    public const string API = 'https://backboard.railway.com/graphql/v2';

    /**
     * The project, environment and MomCRM services the token reaches.
     *
     * @return array{project: string, environment: string, environment_id: string, services: list<array{id: string, name: string}>}
     *
     * @throws CouldNotUpdate
     */
    public static function inspect(string $token): array
    {
        $data = self::send($token, 'query {
            projectToken {
                project { name }
                environment {
                    id
                    name
                    serviceInstances { edges { node { serviceId serviceName source { image } } } }
                }
            }
        }');

        $environment = data_get($data, 'projectToken.environment');
        $environmentId = data_get($environment, 'id');

        if (! is_array($environment) || ! is_string($environmentId)) {
            throw CouldNotUpdate::because(__("Railway didn't accept this token. Use a project token, made in the project's Settings → Tokens."), 'token');
        }

        $runningEnvironmentId = config('app.railway_environment_id');
        $environmentName = self::text(data_get($environment, 'name'));

        if (is_string($runningEnvironmentId) && $runningEnvironmentId !== '' && $runningEnvironmentId !== $environmentId) {
            throw CouldNotUpdate::because(__('This token is for the :environment environment, not the one MomCRM runs in. Make a token for this environment.', ['environment' => $environmentName]), 'token');
        }

        $services = [];

        foreach ((array) data_get($environment, 'serviceInstances.edges', []) as $edge) {
            $id = data_get($edge, 'node.serviceId');
            $image = data_get($edge, 'node.source.image');

            if (is_string($id) && is_string($image) && ReleaseImage::isMomcrm($image)) {
                $services[] = ['id' => $id, 'name' => self::text(data_get($edge, 'node.serviceName'))];
            }
        }

        if ($services === []) {
            throw CouldNotUpdate::because(__('No service in the :environment environment runs :image, so there is nothing to update. Services that build from source update when they are redeployed.', [
                'environment' => $environmentName,
                'image' => ReleaseImage::name(),
            ]), 'token');
        }

        return [
            'project' => self::text(data_get($data, 'projectToken.project.name')),
            'environment' => $environmentName,
            'environment_id' => $environmentId,
            'services' => $services,
        ];
    }

    /**
     * Moves every MomCRM service to the release's image and deploys it.
     *
     * @return list<string> The names of the services being deployed.
     *
     * @throws CouldNotUpdate
     */
    public static function update(string $token, string $version): array
    {
        $target = self::inspect($token);

        foreach ($target['services'] as $service) {
            self::send($token, 'mutation ($serviceId: String!, $environmentId: String!, $image: String!) {
                serviceInstanceUpdate(serviceId: $serviceId, environmentId: $environmentId, input: { source: { image: $image } })
            }', ['serviceId' => $service['id'], 'environmentId' => $target['environment_id'], 'image' => ReleaseImage::name($version)]);
        }

        foreach ($target['services'] as $service) {
            self::send($token, 'mutation ($serviceId: String!, $environmentId: String!) {
                serviceInstanceDeployV2(serviceId: $serviceId, environmentId: $environmentId)
            }', ['serviceId' => $service['id'], 'environmentId' => $target['environment_id']]);
        }

        return array_column($target['services'], 'name');
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * Deploys every MomCRM service again as it is, so they pick up changed
     * variables.
     *
     * @return list<string> The names of the services being deployed.
     *
     * @throws CouldNotUpdate
     */
    public static function redeploy(string $token): array
    {
        $target = self::inspect($token);

        foreach ($target['services'] as $service) {
            self::send($token, 'mutation ($serviceId: String!, $environmentId: String!) {
                serviceInstanceDeployV2(serviceId: $serviceId, environmentId: $environmentId)
            }', ['serviceId' => $service['id'], 'environmentId' => $target['environment_id']]);
        }

        return array_column($target['services'], 'name');
    }

    /**
     * Sends one query or mutation with a project token. Railway answers 200
     * with an `errors` list when it refuses, so both are checked.
     *
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     *
     * @throws CouldNotUpdate
     */
    public static function send(string $token, string $query, array $variables = []): array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders(['Project-Access-Token' => $token])
                ->timeout(20)
                ->post(self::API, ['query' => $query, 'variables' => (object) $variables]);
        } catch (ConnectionException) {
            throw CouldNotUpdate::because(__("Couldn't reach Railway. Try again in a minute."));
        }

        $errors = $response->json('errors');

        if (is_array($errors) && $errors !== []) {
            $message = self::text(data_get($errors, '0.message'));

            throw str_contains(mb_strtolower($message), 'not authorized')
                ? CouldNotUpdate::because(__("Railway didn't accept this token. Use a project token, made in the project's Settings → Tokens."), 'token')
                : CouldNotUpdate::because(__('Railway refused: :message', ['message' => $message]));
        }

        $data = $response->json('data');

        if ($response->failed() || ! is_array($data)) {
            throw CouldNotUpdate::because(__('Railway answered with an error (:status). Try again in a minute.', ['status' => $response->status()]));
        }

        /** @var array<string, mixed> $data */
        return $data;
    }
}
