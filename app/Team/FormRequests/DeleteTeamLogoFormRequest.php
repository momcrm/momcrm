<?php

declare(strict_types=1);

namespace App\Team\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Team\Actions\ChangeTeamLogo;
use App\Team\Actions\FindTeam;
use App\Team\Exceptions\CouldNotUpdateTeam;
use App\Team\Team;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

final class DeleteTeamLogoFormRequest extends FormRequest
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

    public function process(): RedirectResponse
    {
        if ($this->team->getLogoPath()->isNull()) {
            return to_route('team.edit');
        }

        ChangeTeamLogo::remove($this->team);

        RecordActivity::for(
            type: ActivityTypeEnum::TeamLogoRemoved,
            userId: (string) $this->user()?->id,
            teamId: $this->team->getId()->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Logo removed.')]);

        return to_route('team.edit');
    }
}
