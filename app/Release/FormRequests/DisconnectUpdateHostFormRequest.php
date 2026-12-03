<?php

declare(strict_types=1);

namespace App\Release\FormRequests;

use App\Environment\EnvironmentVariables;
use App\Release\UpdateMethodEnum;
use App\UpdateConnection\Actions\DeleteUpdateConnection;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Forgets the token MomCRM updates itself with on Railway or Coolify. The
 * route only matches those two.
 */
final class DisconnectUpdateHostFormRequest extends FormRequest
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

    public function process(UpdateMethodEnum $method): RedirectResponse
    {
        DeleteUpdateConnection::forMethod($method);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('MomCRM no longer has a :host token.', ['host' => $method->label()])]);

        return to_route('environment.edit');
    }
}
