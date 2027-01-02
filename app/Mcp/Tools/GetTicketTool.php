<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\WorkspaceNames;
use App\Shared\Types;
use App\Ticket\Actions\FindTicket;
use App\Ticket\TicketDrawer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_ticket')]
#[Description('Get one ticket with its description, contact, subtasks and comments, by the number people quote or by its id.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetTicketTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->integer()->min(1)->description('The ticket number, such as 123. Give this or `id`.'),
            'id' => $schema->string()->description('The ticket id. Give this or `number`.'),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate([
            'number' => ['required_without:id', 'nullable', 'integer', 'min:1', 'max:2147483647'],
            'id' => ['required_without:number', 'nullable', 'uuid'],
        ]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $id = Types::nullableString($request->get('id'))
            ?? FindTicket::byNumberForTeam(Types::int($request->get('number')), $teamId)->getId()->toNullableString();
        $ticket = $id === null ? null : TicketDrawer::forTicket($id, $person);

        if ($ticket === null) {
            return Response::error(__("There is no such ticket in this team, or this person can't see it."));
        }

        return Response::structured(self::details($ticket, WorkspaceNames::forTickets($teamId)));
    }

    /**
     * What an app needs of the ticket, and no more: what it is given goes to
     * the company that runs it.
     *
     * @param  array<string, mixed>  $ticket
     * @return array<string, mixed>
     */
    private static function details(array $ticket, WorkspaceNames $names): array
    {
        return [
            ...self::only($ticket, ['id', 'number', 'title', 'description']),
            'status' => $names->named(Types::nullableString($ticket['status_id'])),
            'priority' => $names->named(Types::nullableString($ticket['priority_id'])),
            'type' => $names->named(Types::nullableString($ticket['type_id'])),
            'group' => $names->named(Types::nullableString($ticket['group_id'])),
            'company' => self::linkedTo($ticket, 'customer'),
            'project' => self::linkedTo($ticket, 'project'),
            'assignee' => self::linkedTo($ticket, 'assignee'),
            'location' => self::linkedTo($ticket, 'location'),
            'contact' => $ticket['contact'],
            'requester' => $ticket['requester'],
            'labels' => array_column(self::rows($ticket['labels']), 'name'),
            'parent' => $ticket['parent'],
            'subtasks' => array_map(fn (array $subtask): array => [
                ...Arr::only($subtask, ['id', 'number', 'title']),
                'status' => $names->named(Types::nullableString($subtask['status_id'])),
            ], self::rows($ticket['subtasks'])),
            ...self::only($ticket, ['starts_on', 'due_on', 'estimate_minutes', 'response_due_at', 'resolution_due_at', 'first_responded_at', 'closed_at', 'archived_at', 'created_at']),
            'attachments' => array_column(self::rows($ticket['attachments']), 'name'),
            ...self::comments($ticket['comments']),
            'url' => route('tickets.show', Types::string($ticket['id'])),
        ];
    }

    /**
     * @param  array<string, mixed>  $ticket
     * @return array{id: string, name: string}|null
     */
    private static function linkedTo(array $ticket, string $to): ?array
    {
        return self::linked(Types::nullableString($ticket["{$to}_id"]), Types::nullableString($ticket["{$to}_name"]));
    }
}
