<?php

declare(strict_types=1);

namespace App\Environment\Hosts;

use App\Environment\EnvironmentStore;
use App\Environment\Exceptions\CouldNotReachHost;
use App\Release\Hosts\Coolify;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/**
 * The variables of MomCRM's application on Coolify, read and changed through
 * Coolify's API with the token MomCRM updates itself with. Preview
 * deployments' copies are left alone. Coolify sends values back only to a
 * token with the read:sensitive permission, removing one needs delete, and
 * applying them is a deploy.
 */
final class CoolifyVariables implements EnvironmentStore
{
    /**
     * The application's variables as Coolify last sent them, for this request.
     *
     * @var list<array{uuid: string, key: string, value: ?string}>|null
     */
    private ?array $variables = null;

    public function __construct(
        private readonly string $url,
        private readonly string $application,
        private readonly string $token,
        private readonly string $name,
    ) {}

    public function source(): array
    {
        return ['kind' => 'coolify', 'name' => $this->name];
    }

    public function variables(): array
    {
        return array_map(fn (array $variable): array => ['key' => $variable['key'], 'value' => $variable['value']], $this->load());
    }

    public function has(string $key): bool
    {
        return $this->find($key) !== null;
    }

    public function get(string $key): ?string
    {
        return $this->find($key)['value'] ?? null;
    }

    public function set(string $key, string $value): void
    {
        $body = ['key' => $key, 'value' => $value, 'is_preview' => false, 'is_multiline' => str_contains($value, "\n")];

        $this->has($key)
            ? $this->send(fn (PendingRequest $request): Response => $request->patch($this->endpoint('/envs'), $body))
            : $this->send(fn (PendingRequest $request): Response => $request->post($this->endpoint('/envs'), $body));

        $this->variables = null;
    }

    public function unset(string $key): void
    {
        $variable = $this->find($key);

        if ($variable === null) {
            return;
        }

        $this->send(fn (PendingRequest $request): Response => $request->delete($this->endpoint("/envs/{$variable['uuid']}")));

        $this->variables = null;
    }

    public function apply(): string
    {
        $this->send(fn (PendingRequest $request): Response => $request->post("{$this->url}/api/v1/deploy?".http_build_query(['uuid' => $this->application, 'force' => 'false'])));

        return __('Coolify is redeploying MomCRM with the new values. It restarts in a few minutes.');
    }

    /**
     * @return array{uuid: string, key: string, value: ?string}|null
     */
    private function find(string $key): ?array
    {
        return Collection::make($this->load())->firstWhere('key', $key);
    }

    /**
     * A token without read:sensitive gets the variables with their values
     * left out. A variable set to be shown once never comes back with its
     * value, whatever the token: it is listed without one.
     *
     * @return list<array{uuid: string, key: string, value: ?string}>
     */
    private function load(): array
    {
        if ($this->variables !== null) {
            return $this->variables;
        }

        $variables = [];

        foreach ((array) $this->send(fn (PendingRequest $request): Response => $request->get($this->endpoint('/envs')))->json() as $variable) {
            $key = data_get($variable, 'key');
            $uuid = data_get($variable, 'uuid');

            if (! is_string($key) || ! is_string($uuid) || data_get($variable, 'is_preview') === true || isset($variables[$key])) {
                continue;
            }

            $value = data_get($variable, 'value');

            if (! is_string($value) && data_get($variable, 'is_shown_once') !== true) {
                throw CouldNotReachHost::because(__("Coolify didn't send the variables' values. Give MomCRM's API token the read:sensitive permission, or connect a new token that has it."));
            }

            $variables[$key] = ['uuid' => $uuid, 'key' => $key, 'value' => is_string($value) ? $value : null];
        }

        return $this->variables = array_values($variables);
    }

    private function endpoint(string $path): string
    {
        return "{$this->url}/api/v1/applications/{$this->application}{$path}";
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws CouldNotReachHost
     */
    private function send(callable $call): Response
    {
        try {
            $response = $call(Http::acceptJson()->withToken($this->token)->timeout(20));
        } catch (ConnectionException) {
            throw CouldNotReachHost::because(__("Couldn't reach Coolify at :url.", ['url' => $this->url]));
        }

        return match (true) {
            $response->successful() => $response,
            $response->status() === 401 => throw CouldNotReachHost::because(__("Coolify didn't accept MomCRM's API token. Connect a new one.")),
            $response->status() === 403 => throw CouldNotReachHost::because(__("Coolify refused MomCRM's API token.").Coolify::reason($response).' '.__("Editing variables needs the read, read:sensitive, write, delete and deploy permissions, and Coolify's Settings → Advanced must turn API access on and allow MomCRM's server's IP address.")),
            $response->status() === 404 => throw CouldNotReachHost::because(__('Coolify has no such application or variable any more.')),
            default => throw CouldNotReachHost::because(__('Coolify answered with an error (:status).', ['status' => $response->status()]).Coolify::reason($response).' '.__('Try again in a minute.')),
        };
    }
}
