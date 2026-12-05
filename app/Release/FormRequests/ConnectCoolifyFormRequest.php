<?php

declare(strict_types=1);

namespace App\Release\FormRequests;

use App\Environment\EnvironmentVariables;
use App\Release\Actions\StartUpdate;
use App\Release\Exceptions\CouldNotUpdate;
use App\Release\Hosts\Coolify;
use App\Release\UpdateMethodEnum;
use App\Shared\Types;
use App\UpdateConnection\Actions\SaveUpdateConnection;
use App\User\UserEloquentModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Gives MomCRM a Coolify API token and the application's Deploy Webhook,
 * after checking with Coolify that the token reaches that application and that
 * the application is built from MomCRM's own repository or image. With
 * `update`, the update starts straight away, so it takes one click.
 */
final class ConnectCoolifyFormRequest extends FormRequest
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
            'webhook_url' => ['required', 'string', 'max:2048'],
            'token' => ['required', 'string', 'max:255'],
            'update' => ['boolean'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function process(): RedirectResponse
    {
        $token = mb_trim($this->string('token')->toString());

        try {
            $target = Coolify::fromWebhook(mb_trim($this->string('webhook_url')->toString()));
            $application = Coolify::inspect($target['url'], $target['application'], $token);
            Coolify::ensureBuiltFromMomcrm($application);
        } catch (CouldNotUpdate $exception) {
            throw ValidationException::withMessages([$exception->field ?? 'token' => $exception->getMessage()]);
        }

        $user = $this->user();

        SaveUpdateConnection::forMethod(UpdateMethodEnum::Coolify, $token, [
            'url' => $target['url'],
            'application' => $target['application'],
            'name' => $application['name'],
        ], $user instanceof UserEloquentModel ? $user->id : null);

        if (! $this->boolean('update')) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('MomCRM is connected to Coolify.')]);

            return to_route('environment.edit');
        }

        try {
            $message = StartUpdate::by(UpdateMethodEnum::Coolify, Types::nullableString($this->user()?->getAuthIdentifier()));
        } catch (CouldNotUpdate $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The token is saved, but the update did not start: :reason', ['reason' => $exception->getMessage()])]);

            return to_route('environment.edit');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('environment.edit');
    }
}
