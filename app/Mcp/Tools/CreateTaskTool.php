<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\WorkspaceNames;
use App\Shared\Types;
use App\Task\FormRequests\StoreDealTaskFormRequest;
use App\Task\FormRequests\StoreLeadTaskFormRequest;
use App\Task\TaskPriorityEnum;
use App\Task\TaskStatusEnum;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('create_task')]
#[Description('Add something to be done about a lead or a deal. For work on a ticket, open a ticket instead.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class CreateTaskTool extends AbstractChangeTool
{
    /**
     * What the form calls each of them.
     *
     * @var array<string, string>
     */
    private const array FIELDS = [
        'title' => 'title',
        'description' => 'description',
        'status' => 'status',
        'priority' => 'priority',
        'due_on' => 'due_on',
        'assignee_id' => 'assignee_id',
    ];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'lead_id' => $schema->string()->description('The lead it is about. Give this or `deal_id`.'),
            'deal_id' => $schema->string()->description('The deal it is about. Give this or `lead_id`.'),
            'title' => $schema->string()->max(255)->required(),
            'description' => $schema->string(),
            'status' => $schema->string()->enum(array_column(TaskStatusEnum::cases(), 'value'))->description('Defaults to todo.'),
            'priority' => $schema->string()->enum(array_column(TaskPriorityEnum::cases(), 'value'))->description('Defaults to medium.'),
            'due_on' => $schema->string()->description('A date, such as 2027-01-31.'),
            'assignee_id' => $schema->string()->description('A member\'s id, or `me` for the person you work for.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function change(Request $request, UserEloquentModel $person): array
    {
        $request->validate([
            'lead_id' => ['required_without:deal_id', 'prohibits:deal_id', 'nullable', 'uuid'],
            'deal_id' => ['required_without:lead_id', 'nullable', 'uuid'],
        ]);

        $leadId = Types::nullableString($request->get('lead_id'));
        $dealId = Types::string($request->get('deal_id') ?? '');
        $input = self::sent($request, $person, self::FIELDS);
        $task = $leadId === null
            ? self::filledIn(StoreDealTaskFormRequest::class, $person, $input, ['deal' => $dealId])->save()
            : self::filledIn(StoreLeadTaskFormRequest::class, $person, $input, ['lead' => $leadId])->save();

        return [
            ...self::only($task->toListItem(), ['id', 'title', 'description', 'status', 'priority', 'due_on']),
            'assignee' => WorkspaceNames::forTeam((string) $person->current_team_id)->named($task->getAssigneeId()->toNullableString()),
            'url' => $leadId === null ? route('deals.show', $dealId) : route('leads.show', $leadId),
        ];
    }
}
