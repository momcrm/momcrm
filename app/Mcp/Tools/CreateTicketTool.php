<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\SavedTicket;
use App\Ticket\FormRequests\StoreTicketFormRequest;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('create_ticket')]
#[Description('Open a ticket for a company, or in a project. The customer isn\'t told. Look for an open ticket about the same thing first. What is left out gets the team\'s defaults.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class CreateTicketTool extends AbstractChangeTool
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
        'subtasks' => 'subtasks',
    ];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(255)->required(),
            'company_id' => $schema->string()->description('Needed unless `project_id` is given.'),
            'project_id' => $schema->string(),
            'description' => $schema->string()->description('Plain text.'),
            'status_id' => $schema->string(),
            'priority_id' => $schema->string(),
            'type_id' => $schema->string(),
            'group_id' => $schema->string(),
            'assignee_id' => $schema->string()->description('A member\'s id, or `me` for the person you work for.'),
            'contact_id' => $schema->string()->description('Someone who works for the company.'),
            'starts_on' => $schema->string()->description('A date, such as 2027-01-31.'),
            'due_on' => $schema->string()->description('A date, such as 2027-01-31.'),
            'estimate_minutes' => $schema->integer()->min(0),
            'label_ids' => $schema->array()->items($schema->string()),
            'subtasks' => $schema->array()->items($schema->string())->description('Titles of smaller tickets to open under it.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function change(Request $request, UserEloquentModel $person): array
    {
        return SavedTicket::summary(self::filledIn(StoreTicketFormRequest::class, $person, self::sent($request, $person, self::FIELDS))->save());
    }
}
