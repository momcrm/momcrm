<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\GmailTickets;
use App\Mcp\WorkspaceNames;
use App\Shared\Types;
use App\Ticket\Actions\FindTicket;
use App\Ticket\Ticket;
use App\Ticket\TicketListFilters;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_tickets')]
#[Description('List tickets, 25 at a time, newest first unless told otherwise. Every filter is optional and they narrow each other. Shows open tickets unless `status` says otherwise. Leaves out archived tickets and subtasks: `get_ticket` lists a ticket\'s subtasks.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListTicketsTool extends AbstractTool
{
    /**
     * @var list<string>
     */
    private const array STATUSES = [FindTicket::FILTER_OPEN, FindTicket::FILTER_CLOSED, FindTicket::FILTER_ALL];

    /**
     * @var list<string>
     */
    private const array SLAS = [TicketListFilters::SLA_BREACHED, TicketListFilters::SLA_DUE_SOON];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(self::STATUSES)->description('Defaults to open.'),
            'query' => $schema->string()->max(200)->description('Part of the title, or a ticket number.'),
            'assignee' => $schema->string()->description("A member's id, `me` for the person you work for, or `none` for unassigned tickets."),
            'priority_ids' => $schema->array()->items($schema->string())->description('Any of these priorities.'),
            'type_id' => $schema->string()->description('A ticket type id, or `none`.'),
            'group_id' => $schema->string()->description('A group id, or `none`.'),
            'label_id' => $schema->string(),
            'project_id' => $schema->string()->description('A project id, or `none`.'),
            'company_id' => $schema->string()->description('A company id, from `search`.'),
            'sla' => $schema->string()->enum(self::SLAS)->description('Open tickets that missed a deadline, or have one in the next hour.'),
            'sort' => $schema->string()->enum(array_keys(TicketListFilters::SORTS))->description('Defaults to number.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Defaults to desc.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'query' => ['nullable', 'string', 'max:200'],
            'assignee' => ['nullable', self::idOr(TicketListFilters::ASSIGNEE_ME, TicketListFilters::NONE)],
            'priority_ids' => ['nullable', 'array', 'max:50'],
            'priority_ids.*' => ['uuid'],
            'type_id' => ['nullable', self::idOr(TicketListFilters::NONE)],
            'group_id' => ['nullable', self::idOr(TicketListFilters::NONE)],
            'label_id' => ['nullable', 'uuid'],
            'project_id' => ['nullable', self::idOr(TicketListFilters::NONE)],
            'company_id' => ['nullable', 'uuid'],
            'sla' => ['nullable', Rule::in(self::SLAS)],
            'sort' => ['nullable', Rule::in(array_keys(TicketListFilters::SORTS))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => self::PAGE_RULES,
        ]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $names = WorkspaceNames::forTickets($teamId);
        $tickets = FindTicket::paginateFiltered($teamId, $person->id, new TicketListFilters(
            status: Types::nullableString($request->get('status')) ?? FindTicket::FILTER_OPEN,
            search: Types::nullableString($request->get('query')),
            priorities: Types::stringList($request->get('priority_ids') ?? []),
            assignee: Types::nullableString($request->get('assignee')),
            project: Types::nullableString($request->get('project_id')),
            label: Types::nullableString($request->get('label_id')),
            type: Types::nullableString($request->get('type_id')),
            group: Types::nullableString($request->get('group_id')),
            customer: Types::nullableString($request->get('company_id')),
            sla: Types::nullableString($request->get('sla')),
            sort: Types::nullableString($request->get('sort')) ?? 'number',
            direction: self::directionAskedFor($request, 'desc'),
            unsearchedConnectorType: GmailTickets::CONNECTOR_TYPE,
        ), self::PER_PAGE, page: self::pageAskedFor($request));

        $gmail = GmailTickets::among(array_values(array_map(fn (Ticket $ticket): string => $ticket->getId()->toString(), $tickets->items())), $teamId);

        return self::listing('tickets', $tickets, fn (Ticket $ticket): array => self::item($ticket, $names, $gmail));
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(Ticket $ticket, WorkspaceNames $names, GmailTickets $gmail): array
    {
        $company = $ticket->getCustomer()->toNullableData();
        $assignee = $ticket->getAssignee()->toNullableData();
        $project = $ticket->getProject()->toNullableData();

        return [
            'id' => $ticket->getId()->toString(),
            'number' => $ticket->getNumber()->toInteger(),
            ...$gmail->title($ticket->getId()->toString(), $ticket->getTitle()->toString()),
            'status' => $names->named($ticket->getStatusId()->toNullableString()),
            'priority' => $names->named($ticket->getPriorityId()->toNullableString()),
            'type' => $names->named($ticket->getTypeId()->toNullableString()),
            'group' => $names->named($ticket->getGroupId()->toNullableString()),
            'company' => $company === null ? null : ['id' => $company->getId()->toString(), 'name' => $company->getName()->toString()],
            'assignee' => $assignee === null ? null : ['id' => $assignee->getId()->toString(), 'name' => $assignee->getName()->toString()],
            'project' => $project === null ? null : ['id' => $project->getId()->toString(), 'name' => $project->getName()->toString()],
            'labels' => array_column($ticket->getLabels()->toDataCollection()->toTags(), 'name'),
            'due_on' => $ticket->getDueOn()->toNullableCarbon()?->toDateString(),
            'created_at' => $ticket->getCreatedAt()->toNullableISOString(),
            'closed_at' => $ticket->getClosedAt()->toNullableISOString(),
            'url' => route('tickets.show', $ticket->getId()->toString()),
        ];
    }
}
