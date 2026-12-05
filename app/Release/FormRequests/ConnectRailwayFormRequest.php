<?php

declare(strict_types=1);

namespace App\Release\FormRequests;

use App\Environment\EnvironmentVariables;
use App\Release\Actions\StartUpdate;
use App\Release\Exceptions\CouldNotUpdate;
use App\Release\Hosts\Railway;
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
 * Gives MomCRM a Railway project token, after checking with Railway that it
 * reaches the environment MomCRM runs in and that a service there runs
 * MomCRM's image. With `update`, the update starts straight away, so it takes
 * one click.
 */
final class ConnectRailwayFormRequest extends FormRequest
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
            $target = Railway::inspect($token);
        } catch (CouldNotUpdate $exception) {
            throw ValidationException::withMessages([$exception->field ?? 'token' => $exception->getMessage()]);
        }

        $user = $this->user();

        SaveUpdateConnection::forMethod(UpdateMethodEnum::Railway, $token, [
            'project' => $target['project'],
            'environment' => $target['environment'],
        ], $user instanceof UserEloquentModel ? $user->id : null);

        if (! $this->boolean('update')) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('MomCRM is connected to Railway.')]);

            return to_route('environment.edit');
        }

        try {
            $message = StartUpdate::by(UpdateMethodEnum::Railway, Types::nullableString($this->user()?->getAuthIdentifier()));
        } catch (CouldNotUpdate $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The token is saved, but the update did not start: :reason', ['reason' => $exception->getMessage()])]);

            return to_route('environment.edit');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('environment.edit');
    }
}
