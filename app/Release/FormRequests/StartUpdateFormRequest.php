<?php

declare(strict_types=1);

namespace App\Release\FormRequests;

use App\Environment\EnvironmentVariables;
use App\Release\Actions\StartUpdate;
use App\Release\Exceptions\CouldNotUpdate;
use App\Release\UpdateMethodEnum;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * The Environment page's one-click Update. Updates concern the whole
 * installation, so only platform admins may start one.
 */
final class StartUpdateFormRequest extends FormRequest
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
        return [
            'method' => ['required', 'string', Rule::enum(UpdateMethodEnum::class)],
        ];
    }

    public function process(): RedirectResponse
    {
        try {
            $message = StartUpdate::by(UpdateMethodEnum::from($this->string('method')->toString()), Types::nullableString($this->user()?->getAuthIdentifier()));
        } catch (CouldNotUpdate $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return to_route('environment.edit');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('environment.edit');
    }
}
