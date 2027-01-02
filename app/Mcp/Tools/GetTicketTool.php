<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\GmailTickets;
use App\Mcp\WorkspaceNames;
use App\Shared\Types;
use App\Ticket\Actions\FindTicket;
use App\Ticket\TicketDrawer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_ticket')]
#[Description('Get one ticket with its description, contact, subtasks and comments, by the number people quote or by its id. What came in through Gmail is left out, and marked `from_gmail`.')]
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

        $gmail = GmailTickets::among([
            Types::string($ticket['id']),
            ...array_map(Types::string(...), array_column(self::rows([$ticket['parent'], ...self::rows($ticket['subtasks'])]), 'id')),
        ], $teamId);

        return Response::structured(self::details($ticket, WorkspaceNames::forTickets($teamId), $gmail));
    }

    /**
     * What an app needs of the ticket, and no more: what it is given goes to
     * the company that runs it.
     *
     * @param  array<string, mixed>  $ticket
     * @return array<string, mixed>
     */
    private static function details(array $ticket, WorkspaceNames $names, GmailTickets $gmail): array
    {
        $id = Types::string($ticket['id']);
        $isFromGmail = $gmail->opened($id);

        // A file without an uploader came with an email, and could be Gmail's.
        $attachments = self::rows($ticket['attachments']);
        $attachments = $gmail->reached($id) ? array_filter($attachments, fn (array $file): bool => $file['uploaded_by'] !== null) : $attachments;

        return [
            ...self::only($ticket, ['id', 'number']),
            ...$gmail->title($id, Types::string($ticket['title'])),
            'description' => $isFromGmail ? null : $ticket['description'],
            'status' => $names->named(Types::nullableString($ticket['status_id'])),
            'priority' => $names->named(Types::nullableString($ticket['priority_id'])),
            'type' => $names->named(Types::nullableString($ticket['type_id'])),
            'group' => $names->named(Types::nullableString($ticket['group_id'])),
            'company' => self::linkedTo($ticket, 'customer'),
            'project' => self::linkedTo($ticket, 'project'),
            'assignee' => self::linkedTo($ticket, 'assignee'),
            'location' => self::linkedTo($ticket, 'location'),
            'contact' => $isFromGmail ? null : $ticket['contact'],
            'requester' => $isFromGmail ? null : $ticket['requester'],
            'labels' => array_column(self::rows($ticket['labels']), 'name'),
            'parent' => is_array($ticket['parent']) ? self::titled(Types::stringKeyed($ticket['parent']), $gmail) : null,
            'subtasks' => array_map(fn (array $subtask): array => [
                ...self::titled($subtask, $gmail),
                'status' => $names->named(Types::nullableString($subtask['status_id'])),
            ], self::rows($ticket['subtasks'])),
            ...self::only($ticket, ['starts_on', 'due_on', 'estimate_minutes', 'response_due_at', 'resolution_due_at', 'first_responded_at', 'closed_at', 'archived_at', 'created_at']),
            'attachments' => array_column($attachments, 'name'),
            'attachments_left_out' => count(self::rows($ticket['attachments'])) - count($attachments),
            ...self::comments(array_map(
                fn (array $comment): array => $gmail->wroteComment(Types::string($comment['id'])) ? [...$comment, 'author_name' => null, 'body' => null, 'from_gmail' => true] : $comment,
                self::rows($ticket['comments']),
            )),
            'url' => route('tickets.show', $id),
        ];
    }

    /**
     * The ticket above this one, or one below it.
     *
     * @param  array<string, mixed>  $ticket
     * @return array<string, mixed>
     */
    private static function titled(array $ticket, GmailTickets $gmail): array
    {
        return [...self::only($ticket, ['id', 'number']), ...$gmail->title(Types::string($ticket['id']), Types::string($ticket['title']))];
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
