<?php

declare(strict_types=1);

namespace App\Environment\Hosts;

use App\Environment\EnvironmentStore;
use App\Environment\Exceptions\CouldNotReachHost;
use App\Release\Exceptions\CouldNotUpdate;
use App\Release\Hosts\Railway;

/**
 * The variables of the Railway service MomCRM runs as, read and changed
 * through Railway's API with the project token MomCRM updates itself with.
 * The worker and the scheduler refer to this service's variables, so they
 * change with it. Values are kept as written, `${{Service.VAR}}` references
 * included, and the variables Railway adds itself (RAILWAY_*) are left out.
 * Changes are saved without deploying; applying them deploys every MomCRM
 * service.
 */
final class RailwayVariables implements EnvironmentStore
{
    /**
     * @var array{project_id: string, environment_id: string}|null
     */
    private ?array $target = null;

    /**
     * @var array<string, string>|null
     */
    private ?array $variables = null;

    public function __construct(
        private readonly string $token,
        private readonly string $serviceId,
        private readonly string $name,
    ) {}

    public function source(): array
    {
        return ['kind' => 'railway', 'name' => $this->name];
    }

    public function variables(): array
    {
        $variables = [];

        foreach ($this->load() as $key => $value) {
            $variables[] = ['key' => $key, 'value' => $value];
        }

        return $variables;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->load());
    }

    public function get(string $key): ?string
    {
        return $this->load()[$key] ?? null;
    }

    public function set(string $key, string $value): void
    {
        $this->send('mutation ($input: VariableUpsertInput!) { variableUpsert(input: $input) }', [
            'input' => [...$this->input(), 'name' => $key, 'value' => $value, 'skipDeploys' => true],
        ]);

        $this->variables = null;
    }

    public function unset(string $key): void
    {
        $this->send('mutation ($input: VariableDeleteInput!) { variableDelete(input: $input) }', [
            'input' => [...$this->input(), 'name' => $key],
        ]);

        $this->variables = null;
    }

    public function apply(): string
    {
        try {
            $services = Railway::redeploy($this->token);
        } catch (CouldNotUpdate $exception) {
            throw CouldNotReachHost::because($exception->getMessage());
        }

        return __('Railway is redeploying :services with the new values.', ['services' => implode(', ', $services)]);
    }

    /**
     * @return array<string, string>
     */
    private function load(): array
    {
        if ($this->variables !== null) {
            return $this->variables;
        }

        $data = $this->send('query ($projectId: String!, $environmentId: String!, $serviceId: String) {
            variables(projectId: $projectId, environmentId: $environmentId, serviceId: $serviceId, unrendered: true)
        }', $this->input());

        $variables = [];

        foreach ((array) ($data['variables'] ?? []) as $key => $value) {
            if (is_string($key) && is_string($value) && ! str_starts_with($key, 'RAILWAY_')) {
                $variables[$key] = $value;
            }
        }

        return $this->variables = $variables;
    }

    /**
     * The project and environment the token reaches, and this service.
     *
     * @return array{projectId: string, environmentId: string, serviceId: string}
     */
    private function input(): array
    {
        if ($this->target === null) {
            $data = $this->send('query { projectToken { projectId environmentId } }');
            $projectId = data_get($data, 'projectToken.projectId');
            $environmentId = data_get($data, 'projectToken.environmentId');

            if (! is_string($projectId) || ! is_string($environmentId)) {
                throw CouldNotReachHost::because(__("Railway didn't say which project MomCRM's token is for. Connect a new project token."));
            }

            $this->target = ['project_id' => $projectId, 'environment_id' => $environmentId];
        }

        return ['projectId' => $this->target['project_id'], 'environmentId' => $this->target['environment_id'], 'serviceId' => $this->serviceId];
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     *
     * @throws CouldNotReachHost
     */
    private function send(string $query, array $variables = []): array
    {
        try {
            return Railway::send($this->token, $query, $variables);
        } catch (CouldNotUpdate $exception) {
            throw CouldNotReachHost::because($exception->getMessage());
        }
    }
}
