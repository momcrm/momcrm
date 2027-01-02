<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\WorkspaceNames;
use App\Project\Actions\FindProject;
use App\Project\Project;
use App\Project\ProjectOverview;
use App\Shared\Types;
use App\User\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_project')]
#[Description('Get one project with its description, members, milestones and how many tickets are in each status. `list_tickets` with its `project_id` lists the tickets.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetProjectTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The project id, from `list_projects` or `search`.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'uuid']]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $project = FindProject::withDetailsForTeam(Types::string($request->get('id')), $teamId, $person->id);

        if ($project->isNull()) {
            return Response::error(__("There is no such project in this team, or this person can't see it."));
        }

        return Response::structured(self::details($project, WorkspaceNames::forTickets($teamId)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function details(Project $project, WorkspaceNames $names): array
    {
        $overview = ProjectOverview::for($project->getId()->toString());

        return [
            ...ListProjectsTool::item($project),
            'description' => $project->getDescription()->toNullableString(),
            'visibility' => $project->getVisibility()->toString(),
            'group' => $names->named($project->getGroupId()->toNullableString()),
            'archived_at' => $project->getArchivedAt()->toNullableISOString(),
            'members' => array_values($project->getMembers()->toDataCollection()
                ->map(fn (User $member): array => ['id' => $member->getId()->toString(), 'name' => $member->getName()->toString()])
                ->all()),
            'milestones' => array_map(
                fn (array $milestone): array => self::only($milestone, ['id', 'name', 'due_on', 'completed_at']),
                self::rows($overview['milestones']),
            ),
            'tickets_by_status' => array_map(
                fn (string $statusId, int $count): array => ['status' => $names->named($statusId), 'count' => $count],
                array_keys($overview['statusCounts']),
                array_values($overview['statusCounts']),
            ),
        ];
    }
}
