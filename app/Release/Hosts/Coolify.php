<?php

declare(strict_types=1);

namespace App\Release\Hosts;

use App\Release\Actions\CheckForUpdates;
use App\Release\Exceptions\CouldNotUpdate;
use App\Release\ReleaseImage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Updates MomCRM on Coolify through its API: the application is pointed at the
 * new release, then deployed. An application built from this repository (the
 * Docker Compose file) is pointed at the release's git tag; one that runs the
 * published image is given the release's image tag. The application is found
 * from its Deploy Webhook address, and the API token needs the read, write and
 * deploy permissions. An application built from anything else, such as a
 * fork or a private deploy repository, is never pointed at a release.
 */
final readonly class Coolify
{
    /**
     * Coolify's name for an application that runs a ready-made image.
     */
    public const string DOCKER_IMAGE = 'dockerimage';

    /**
     * Coolify's address and the application's id, from the Deploy Webhook
     * shown on the application's Webhooks tab, such as
     * https://coolify.example.com/api/v1/deploy?uuid=abc123&force=false.
     *
     * @return array{url: string, application: string}
     *
     * @throws CouldNotUpdate
     */
    public static function fromWebhook(string $webhook): array
    {
        $parts = parse_url($webhook);
        parse_str($parts['query'] ?? '', $query);
        $path = $parts['path'] ?? '';
        $application = $query['uuid'] ?? null;

        if (! in_array($parts['scheme'] ?? null, ['http', 'https'], true) || ! isset($parts['host'])
            || ! str_ends_with($path, '/api/v1/deploy') || ! is_string($application) || $application === '') {
            throw CouldNotUpdate::because(__("That isn't a Coolify Deploy Webhook. Copy it from the application's Webhooks tab: it ends in /api/v1/deploy?uuid=…"), 'webhook_url');
        }

        $url = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '').mb_substr($path, 0, -mb_strlen('/api/v1/deploy'));

        return ['url' => $url, 'application' => $application];
    }

    /**
     * The application's name, how it is built, and what from: the image it
     * runs, or the git repository it is built from.
     *
     * @return array{name: string, build_pack: string, source: string}
     *
     * @throws CouldNotUpdate
     */
    public static function inspect(string $url, string $application, string $token): array
    {
        $response = self::checked(self::send(fn (PendingRequest $request): Response => $request->get("{$url}/api/v1/applications/{$application}"), $token));

        $buildPack = $response->json('build_pack');

        if (! is_string($buildPack)) {
            throw CouldNotUpdate::because(__("Coolify didn't say how the application is built. Check that the webhook is for an application."), 'webhook_url');
        }

        $source = $buildPack === self::DOCKER_IMAGE ? $response->json('docker_registry_image_name') : $response->json('git_repository');

        return [
            'name' => is_string($response->json('name')) ? $response->json('name') : '',
            'build_pack' => $buildPack,
            'source' => is_string($source) ? $source : '',
        ];
    }

    /**
     * Points the application at the release and deploys it.
     *
     * @throws CouldNotUpdate
     */
    public static function update(string $url, string $application, string $token, string $version): void
    {
        $target = self::inspect($url, $application, $token);
        self::ensureBuiltFromMomcrm($target);

        $change = $target['build_pack'] === self::DOCKER_IMAGE
            ? ['docker_registry_image_tag' => $version]
            : ['git_branch' => "v{$version}"];

        self::checked(self::send(fn (PendingRequest $request): Response => $request->patch("{$url}/api/v1/applications/{$application}", $change), $token));
        self::checked(self::send(fn (PendingRequest $request): Response => $request->post("{$url}/api/v1/deploy?".http_build_query(['uuid' => $application, 'force' => 'false'])), $token));
    }

    /**
     * Refuses an application MomCRM must never point at a release, before a
     * token for it is saved as well as before it is updated.
     *
     * @param  array{name: string, build_pack: string, source: string}  $application
     *
     * @throws CouldNotUpdate
     */
    public static function ensureBuiltFromMomcrm(array $application): void
    {
        if (! self::isBuiltFromMomcrm($application['build_pack'], $application['source'])) {
            throw CouldNotUpdate::because(__("This Coolify application isn't built from :repository, so MomCRM won't point it at a release. Update it the way you deploy it.", ['repository' => CheckForUpdates::repository()]), 'webhook_url');
        }
    }

    /**
     * Whether the application runs MomCRM's published image, or is built from
     * MomCRM's own repository, however Coolify writes its address
     * (`momcrm/momcrm`, `https://github.com/momcrm/momcrm.git`,
     * `git@github.com:momcrm/momcrm.git`).
     */
    public static function isBuiltFromMomcrm(string $buildPack, string $source): bool
    {
        if ($buildPack === self::DOCKER_IMAGE) {
            return ReleaseImage::isMomcrm($source);
        }

        return preg_match('~([^/:]+/[^/:]+?)(?:\.git)?/?$~', $source, $matches) === 1
            && mb_strtolower($matches[1]) === mb_strtolower(CheckForUpdates::repository());
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws CouldNotUpdate
     */
    private static function send(callable $call, string $token): Response
    {
        try {
            return $call(Http::acceptJson()->withToken($token)->timeout(20));
        } catch (ConnectionException) {
            throw CouldNotUpdate::because(__("Couldn't reach Coolify at that address."), 'webhook_url');
        }
    }

    /**
     * @throws CouldNotUpdate
     */
    private static function checked(Response $response): Response
    {
        return match (true) {
            $response->successful() => $response,
            $response->status() === 401 => throw CouldNotUpdate::because(__("Coolify didn't accept this API token."), 'token'),
            $response->status() === 403 => throw CouldNotUpdate::because(__('Coolify refused this API token.').self::reason($response).' '.__("The token needs the read, write and deploy permissions, and Coolify's Settings → Advanced must turn API access on and allow MomCRM's server's IP address."), 'token'),
            $response->status() === 404 => throw CouldNotUpdate::because(__("Coolify has no application with this webhook's id."), 'webhook_url'),
            default => throw CouldNotUpdate::because(__('Coolify answered with an error (:status).', ['status' => $response->status()]).self::reason($response).' '.__('Try again in a minute.')),
        };
    }

    /**
     * Coolify's own words for a refusal, such as "API is disabled." or
     * "Missing required permissions: read", ready to follow a sentence. Empty
     * when it gave none.
     */
    public static function reason(Response $response): string
    {
        $message = $response->json('message');

        return is_string($message) && mb_trim($message) !== ''
            ? ' '.__('Coolify said: ":message"', ['message' => mb_trim($message)])
            : '';
    }
}
