<?php

declare(strict_types=1);

namespace App\Team\FormRequests;

use App\Team\Actions\FindTeam;
use App\Team\Actions\UpdateTeam;
use App\Team\Exceptions\CouldNotUpdateTeam;
use App\Team\Team;
use App\Team\TeamSidebar;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Saves the order of the team's sidebar, as arranged in Settings.
 */
final class UpdateSidebarFormRequest extends FormRequest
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

        return Gate::authorize('manageSidebar', $this->team);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return TeamSidebar::rules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sections.*.title.max' => __('Keep section headings to :max characters.', ['max' => TeamSidebar::MAX_TITLE_LENGTH]),
        ];
    }

    public function process(): RedirectResponse
    {
        UpdateTeam::fromTeam($this->team->setSidebarLayout(TeamSidebar::resolve($this->validated())));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sidebar saved.')]);

        return to_route('sidebar-settings.edit');
    }
}
