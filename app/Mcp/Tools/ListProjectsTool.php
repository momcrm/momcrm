<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Project\Actions\FindProject;
use App\Project\Project;
use App\Project\ProjectStatusEnum;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_projects')]
#[Description('List the team\'s projects this person can see, up to 200, with how far their tickets are. Every filter is optional. Leaves out archived projects.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListProjectsTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Part of the name.'),
            'status' => $schema->string()->enum(array_column(ProjectStatusEnum::cases(), 'value')),
            'company_id' => $schema->string(),
            'label_id' => $schema->string(),
            'sort' => $schema->string()->enum(FindProject::SORTS)->description('Defaults to name.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Defaults to asc.'),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::enum(ProjectStatusEnum::class)],
            'company_id' => ['nullable', 'uuid'],
            'label_id' => ['nullable', 'uuid'],
            'sort' => ['nullable', Rule::in(FindProject::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $person = $this->person($request);
        $projects = FindProject::listForTeam(
            (string) $person->current_team_id,
            $person->id,
            search: Types::nullableString($request->get('query')),
            status: Types::nullableString($request->get('status')),
            sort: Types::nullableString($request->get('sort')) ?? 'name',
            direction: self::directionAskedFor($request, 'asc'),
            labelId: Types::nullableString($request->get('label_id')),
            customerId: Types::nullableString($request->get('company_id')),
        );

        return Response::structured([
            'projects' => array_values($projects->map(self::item(...))->all()),
            'total' => $projects->count(),
        ]);
    }

    /**
     * A project with its company, lead and how many of its tickets are done.
     * Expects it to have been found with them loaded.
     *
     * @return array<string, mixed>
     */
    public static function item(Project $project): array
    {
        $company = $project->getCustomer()->toNullableData();
        $lead = $project->getLead()->toNullableData();

        return [
            'id' => $project->getId()->toString(),
            'number' => $project->getNumber()->toInteger(),
            'name' => $project->getName()->toString(),
            'status' => $project->getStatus()->toString(),
            'company' => self::linked($company?->getId()->toString(), $company?->getName()->toString()),
            'lead' => self::linked($lead?->getId()->toString(), $lead?->getName()->toString()),
            'labels' => array_column($project->getLabels()->toDataCollection()->toTags(), 'name'),
            'starts_on' => $project->getStartsOn()->toNullableCarbon()?->toDateString(),
            'due_on' => $project->getDueOn()->toNullableCarbon()?->toDateString(),
            'tickets_count' => $project->getTicketsCount()->toInteger(),
            'closed_tickets_count' => $project->getClosedTicketsCount()->toInteger(),
            'overdue_tickets_count' => $project->getOverdueTicketsCount()->toInteger(),
            'url' => route('projects.show', $project->getId()->toString()),
        ];
    }
}
