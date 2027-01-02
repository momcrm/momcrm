<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\TimeEntry\FormRequests\StoreTimeEntryFormRequest;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('log_time')]
#[Description('Log time the person spent on a ticket. It isn\'t billed: they can log billable time in MomCRM.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class LogTimeTool extends AbstractChangeTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...self::ticketSchema($schema),
            'minutes' => $schema->integer()->min(1)->max(1440)->required(),
            'worked_on' => $schema->string()->description('A date, such as 2027-01-31. Defaults to today.'),
            'note' => $schema->string()->max(200)->description('What the time went on.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function change(Request $request, UserEloquentModel $person): array
    {
        $ticketId = self::ticketId($request, $person);

        // Never billable, whatever the app sent: it doesn't charge anyone.
        $entry = self::filledIn(StoreTimeEntryFormRequest::class, $person, [
            ...self::sent($request, $person, ['minutes' => 'minutes', 'worked_on' => 'worked_on', 'note' => 'note']),
            'billable' => false,
        ], ['ticket' => $ticketId])->save();

        return [
            'id' => $entry->getId()->toString(),
            'minutes' => $entry->getMinutes()->toInteger(),
            'worked_on' => $entry->getWorkedOn()->toNullableCarbon()?->toDateString(),
            'note' => $entry->getNote()->toNullableString(),
            'is_billable' => $entry->getBillable()->toBoolean(),
            'ticket_url' => route('tickets.show', $ticketId),
        ];
    }
}
