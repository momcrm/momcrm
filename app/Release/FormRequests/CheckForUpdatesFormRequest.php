<?php

declare(strict_types=1);

namespace App\Release\FormRequests;

use App\Environment\EnvironmentVariables;
use App\Release\Actions\CheckForUpdates;
use App\Release\UpdateStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * The Environment page's "Check now": the daily check, run straight away.
 * Updates concern the whole installation, so only platform admins may ask.
 */
final class CheckForUpdatesFormRequest extends FormRequest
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
        if (! CheckForUpdates::isEnabled()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Update checks are turned off with MOMCRM_CHECK_FOR_UPDATES.')]);

            return to_route('environment.edit');
        }

        if (! CheckForUpdates::run()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __("Couldn't reach GitHub to check for updates. Try again later.")]);

            return to_route('environment.edit');
        }

        $status = UpdateStatus::present();

        Inertia::flash('toast', ['type' => 'success', 'message' => $status['is_update_available']
            ? __('MomCRM :version is available.', ['version' => $status['latest']])
            : __('MomCRM is up to date.'),
        ]);

        return to_route('environment.edit');
    }
}
