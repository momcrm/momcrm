<?php

declare(strict_types=1);

namespace App\Environment\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Environment\EnvironmentStore;
use App\Environment\EnvironmentVariables;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

/**
 * Makes the running app use the saved variables: the `.env` is read again
 * (see EnvironmentFile::apply()), or the host redeploys MomCRM.
 */
final class ApplyEnvironmentFormRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::authorize('manage', EnvironmentVariables::class);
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
        $store = app(EnvironmentStore::class);
        $message = $store->apply();
        EnvironmentVariables::markApplied();

        Log::notice('Environment applied', ['source' => $store->source()['kind'], 'config_cached' => app()->configurationIsCached(), 'user' => $this->user()?->getAuthIdentifier()]);

        RecordActivity::for(type: ActivityTypeEnum::EnvironmentApplied, userId: Types::nullableString($this->user()?->getAuthIdentifier()));

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('environment.edit');
    }
}
