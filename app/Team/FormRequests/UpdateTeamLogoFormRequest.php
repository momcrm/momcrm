<?php

declare(strict_types=1);

namespace App\Team\FormRequests;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Team\Actions\ChangeTeamLogo;
use App\Team\Actions\FindTeam;
use App\Team\Exceptions\CouldNotUpdateTeam;
use App\Team\Team;
use App\Team\TeamLogo;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

final class UpdateTeamLogoFormRequest extends FormRequest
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
     * @return array<string, array<int, string|Closure>>
     */
    public function rules(): array
    {
        return TeamLogo::rules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return TeamLogo::messages();
    }

    public function process(): RedirectResponse
    {
        $file = $this->file(TeamLogo::FIELD);

        if ($file instanceof UploadedFile) {
            ChangeTeamLogo::to($this->team, $file);
        }

        RecordActivity::for(
            type: ActivityTypeEnum::TeamLogoChanged,
            userId: (string) $this->user()?->id,
            teamId: $this->team->getId()->toString(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Logo saved. Emails your team sends now show it.')]);

        return to_route('team.edit');
    }
}
