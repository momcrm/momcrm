<?php

declare(strict_types=1);

namespace App\Team\FormRequests;

use App\Team\Actions\FindTeam;
use App\Team\Actions\UpdateTeam;
use App\Team\Exceptions\CouldNotUpdateTeam;
use App\Team\Properties\SecretConfirmationMinutes;
use App\Team\Team;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Sets how long people can reveal the team's secrets after confirming it's
 * them. The audit trail records the change.
 */
final class UpdateSecretConfirmationFormRequest extends FormRequest
{
    public Team $team;

    public function __construct()
    {
        parent::__construct();

        $this->team = Team::new();
    }

    /**
     * @throws CouldNotUpdateTeam
     */
    public function authorize(): Response
    {
        $this->team = FindTeam::byIdForMember(
            id: $this->user()?->current_team_id,
            userId: (string) $this->user()?->id,
        );

        if ($this->team->isNull()) {
            throw CouldNotUpdateTeam::notFound();
        }

        return Gate::authorize('update', $this->team);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            SecretConfirmationMinutes::getNameForValidation() => SecretConfirmationMinutes::getValidationRulesForUpdate($this),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            SecretConfirmationMinutes::getNameForValidation().'.in' => __('Choose one of the times in the list.'),
        ];
    }

    public function process(): RedirectResponse
    {
        UpdateTeam::fromTeam($this->team->setPropertyIfExists($this->validated()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved for everyone in the team.')]);

        return to_route('team.edit');
    }
}
