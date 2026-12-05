<?php

declare(strict_types=1);

namespace App\Environment\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Environment\EnvironmentStore;
use App\Environment\EnvironmentVariables;
use App\Environment\Exceptions\CouldNotChangeEnvironmentVariable;
use App\Environment\Exceptions\CouldNotFindEnvironmentVariable;
use App\Environment\Exceptions\CouldNotWriteEnvironmentFile;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

/**
 * Removes a variable from the `.env`, duplicates included, after backing the
 * file up. Its config falls back to the default once the environment is applied.
 */
final class DeleteEnvironmentVariableFormRequest extends FormRequest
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

    public function process(): RedirectResponse
    {
        try {
            $this->environment()->unset($this->variableKey);
        } catch (CouldNotWriteEnvironmentFile $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return to_route('environment.edit');
        }

        EnvironmentVariables::markChanged();
        Log::notice('Environment variable removed', ['key' => $this->variableKey, 'user' => $this->user()?->getAuthIdentifier()]);
        RecordActivity::for(type: ActivityTypeEnum::EnvironmentVariableRemoved, userId: Types::nullableString($this->user()?->getAuthIdentifier()), details: ['fields' => [$this->variableKey]]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':key removed. Apply the environment for it to take effect.', ['key' => $this->variableKey])]);

        return to_route('environment.edit');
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
