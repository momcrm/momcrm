<?php

declare(strict_types=1);

namespace App\Team\FormRequests;

use App\Team\Actions\FindTeam;
use App\Team\Actions\UpdateTeam;
use App\Team\Exceptions\CouldNotUpdateTeam;
use App\Team\Properties\AllowsAiApps;
use App\Team\Team;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Turns AI apps on or off for the whole team. Off stops every connected app at
 * once, and on again lets the same ones back in. The audit trail records the
 * change.
 */
final class UpdateAiAppsAccessFormRequest extends FormRequest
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
            AllowsAiApps::getNameForValidation() => AllowsAiApps::getValidationRulesForUpdate($this),
        ];
    }

    public function process(): RedirectResponse
    {
        UpdateTeam::fromTeam($this->team->setPropertyIfExists($this->validated()));

        Inertia::flash('toast', ['type' => 'success', 'message' => $this->team->getAllowsAiApps()->toBoolean()
            ? __('The team can connect AI apps now.')
            : __('AI apps are off. The ones people connected have stopped working.')]);

        return to_route('team.edit');
    }
}
