<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\GmailTickets;
use App\Mcp\SavedTicket;
use App\Ticket\FormRequests\PatchTicketFormRequest;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('update_ticket')]
#[Description('Change a ticket: its status, who it is assigned to, its priority, dates and so on. Give only what changes. Null empties a field. The customer isn\'t told. To add something you found out, use `add_ticket_note` and leave the description as the customer wrote it.')]
#[IsDestructive(true)]
#[IsOpenWorld(false)]
final class UpdateTicketTool extends AbstractChangeTool
{
    /**
     * What the form calls each of them.
     *
     * @var array<string, string>
     */
    private const array FIELDS = [
        'title' => 'title',
        'description' => 'description',
        'status_id' => 'status_id',
        'priority_id' => 'priority_id',
        'type_id' => 'type_id',
        'group_id' => 'group_id',
        'assignee_id' => 'assignee_id',
        'company_id' => 'customer_id',
        'contact_id' => 'contact_id',
        'project_id' => 'project_id',
        'starts_on' => 'starts_on',
        'due_on' => 'due_on',
        'estimate_minutes' => 'estimate_minutes',
        'label_ids' => 'label_ids',
    ];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...self::ticketSchema($schema),
            'title' => $schema->string()->max(255),
            'company_id' => $schema->string()->nullable()->description('Changing it empties the contact.'),
            'project_id' => $schema->string()->nullable(),
            'description' => $schema->string()->nullable()->description('Plain text.'),
            'status_id' => $schema->string(),
            'priority_id' => $schema->string(),
            'type_id' => $schema->string()->nullable(),
            'group_id' => $schema->string()->nullable(),
            'assignee_id' => $schema->string()->nullable()->description('A member\'s id, or `me` for the person you work for.'),
            'contact_id' => $schema->string()->nullable()->description('Someone who works for the company.'),
            'starts_on' => $schema->string()->nullable()->description('A date, such as 2027-01-31.'),
            'due_on' => $schema->string()->nullable()->description('A date, such as 2027-01-31.'),
            'estimate_minutes' => $schema->integer()->min(0)->nullable(),
            'label_ids' => $schema->array()->items($schema->string())->description('Every label it should have. Ones left out are taken off.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function change(Request $request, UserEloquentModel $person): array
    {
        $ticketId = self::ticketId($request, $person);
        $form = self::filledIn(PatchTicketFormRequest::class, $person, self::sent($request, $person, self::FIELDS), ['ticket' => $ticketId]);
        $unseen = array_intersect(['title', 'description'], array_keys($request->all()));

        // It can't see what it would write over.
        if ($unseen !== [] && GmailTickets::among([$ticketId], (string) $person->current_team_id)->opened($ticketId)) {
            throw ValidationException::withMessages(array_fill_keys($unseen, __("This ticket came in through Gmail, so its title and description aren't shown to AI apps and can only be changed in MomCRM.")));
        }

        return SavedTicket::summary($form->save());
    }
}
