<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Comment\CommentVisibilityEnum;
use App\Comment\FormRequests\StoreCommentFormRequest;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('add_ticket_note')]
#[Description('Add an internal note to a ticket. Only the team sees it. It is not a reply, and nothing is sent to the customer.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class AddTicketNoteTool extends AbstractChangeTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...self::ticketSchema($schema),
            'body' => $schema->string()->description('Plain text.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function change(Request $request, UserEloquentModel $person): array
    {
        $ticketId = self::ticketId($request, $person);

        // Always internal, whatever the app sent: it never writes to a customer.
        $note = self::filledIn(StoreCommentFormRequest::class, $person, [
            'body' => $request->get('body'),
            'visibility' => CommentVisibilityEnum::Internal->value,
        ], ['ticket' => $ticketId])->save();

        return [
            'id' => $note->getId()->toString(),
            'visibility' => $note->getVisibility()->toString(),
            'body' => $note->getBody()->toString(),
            'ticket_url' => route('tickets.show', $ticketId),
        ];
    }
}
