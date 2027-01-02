<?php

declare(strict_types=1);

namespace App\TeamUser\Actions;

use App\AiConnection\Actions\DisconnectAiApp;
use App\AiConnection\Actions\FindAiConnection;
use App\AuditLog\Actions\SyncAuditedRelation;
use App\Favorite\FavoriteEloquentModel;
use App\Group\GroupEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Shared\Table;
use App\TeamUser\TeamUser;
use App\TeamUser\TeamUserEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\Ticket\TicketStatusCategoryEnum;
use Illuminate\Support\Facades\DB;

/**
 * Takes a person out of a team: out of its groups and projects, off its open
 * tickets and project leads, and finally out of the team itself. The AI apps
 * they connected to it are disconnected. Their closed
 * tickets, comments and activity stay as they were.
 */
final readonly class RemoveTeamMember
{
    public function __construct(
        private TeamUser $membership,
    ) {}

    public function __invoke(): void
    {
        $teamId = $this->membership->getTeamId()->toString();
        $userId = $this->membership->getUserId()->toString();

        DB::transaction(function () use ($teamId, $userId): void {
            // One record at a time, so each group, project and ticket's audit
            // trail says the person was taken off it.
            GroupEloquentModel::query()
                ->withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->whereIn('id', DB::table(Table::GroupUser->value)->select('group_id')->where('user_id', $userId))
                ->get()
                ->each(fn (GroupEloquentModel $group) => SyncAuditedRelation::removing($group->members(), [$userId], 'members', 'role'));

            ProjectEloquentModel::query()
                ->withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->whereIn('id', DB::table(Table::ProjectUser->value)->select('project_id')->where('user_id', $userId))
                ->get()
                ->each(fn (ProjectEloquentModel $project) => SyncAuditedRelation::removing($project->members(), [$userId], 'members'));

            ProjectEloquentModel::query()
                ->withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->where('lead_id', $userId)
                ->get()
                ->each(fn (ProjectEloquentModel $project): bool => $project->update(['lead_id' => null]));

            TicketEloquentModel::query()
                ->withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->where('assignee_id', $userId)
                ->whereIn('status_id', TicketStatusCategoryEnum::Open->statusIds())
                ->lazyById()
                ->each(fn (TicketEloquentModel $ticket): bool => $ticket->update(['assignee_id' => null]));

            // What they starred in the team is theirs alone, and would go on
            // telling them about tickets they can no longer open.
            FavoriteEloquentModel::query()
                ->withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->where('user_id', $userId)
                ->delete();

            DisconnectAiApp::fromAiConnections(FindAiConnection::allForUser($userId, $teamId));

            TeamUserEloquentModel::query()
                ->find($this->membership->getId()->toString())
                ?->delete();
        });
    }

    public static function fromTeamUser(TeamUser $membership): void
    {
        new self($membership)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
