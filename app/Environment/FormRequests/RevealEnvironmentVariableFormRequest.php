<?php

declare(strict_types=1);

namespace App\Environment\FormRequests;

use App\Environment\EnvironmentStore;
use App\Environment\EnvironmentVariables;
use App\Environment\Exceptions\CouldNotChangeEnvironmentVariable;
use App\Environment\Exceptions\CouldNotFindEnvironmentVariable;
use App\Environment\Exceptions\CouldNotReachHost;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * Hands one variable's value, secrets included, to the page that asked, as
 * JSON that is never cached. Each secret revealed is logged.
 */
final class RevealEnvironmentVariableFormRequest extends FormRequest
{
    private ?EnvironmentStore $store = null;

    public string $variableKey = '';

    /**
     * Only a platform admin gets past, and never for a locked variable.
     *
     * @throws CouldNotChangeEnvironmentVariable
     * @throws CouldNotFindEnvironmentVariable
     */
    public function authorize(): Response
    {
        $response = Gate::authorize('manage', EnvironmentVariables::class);

        $this->variableKey = (string) $this->route('variable');
        EnvironmentVariables::ensureEditable($this->environment(), $this->variableKey);

        return $response;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function process(): JsonResponse
    {
        if (EnvironmentVariables::isSecret($this->variableKey)) {
            Log::notice('Environment variable revealed', ['key' => $this->variableKey, 'user' => $this->user()?->getAuthIdentifier()]);
        }

        $value = $this->environment()->get($this->variableKey);

        if ($value === null) {
            throw CouldNotReachHost::because(__(':key is write-only: the host never sends its value back.', ['key' => $this->variableKey]));
        }

        return response()
            ->json(['value' => $value])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * One store for the whole request, so a host is asked for its variables
     * once.
     */
    private function environment(): EnvironmentStore
    {
        return $this->store ??= app(EnvironmentStore::class);
    }
}
