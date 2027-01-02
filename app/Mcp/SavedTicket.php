<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Customer\Actions\FindCustomer;
use App\Ticket\Ticket;

/**
 * What an app is told of a ticket it opened or changed: enough to say what
 * happened. `get_ticket` has the rest.
 */
final class SavedTicket
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Ticket $ticket): array
    {
        $teamId = $ticket->getTeamId()->toString();
        $names = WorkspaceNames::forTickets($teamId);
        $company = FindCustomer::byIdForTeam($ticket->getCustomerId()->toNullableString(), $teamId);

        return [
            'id' => $ticket->getId()->toString(),
            'number' => $ticket->getNumber()->toInteger(),
            ...GmailTickets::among([$ticket->getId()->toString()], $teamId)->title($ticket->getId()->toString(), $ticket->getTitle()->toString()),
            'status' => $names->named($ticket->getStatusId()->toNullableString()),
            'priority' => $names->named($ticket->getPriorityId()->toNullableString()),
            'type' => $names->named($ticket->getTypeId()->toNullableString()),
            'group' => $names->named($ticket->getGroupId()->toNullableString()),
            'assignee' => $names->named($ticket->getAssigneeId()->toNullableString()),
            'company' => $company->isNull() ? null : ['id' => $company->getId()->toString(), 'name' => $company->getName()->toString()],
            'due_on' => $ticket->getDueOn()->toNullableCarbon()?->toDateString(),
            'url' => route('tickets.show', $ticket->getId()->toString()),
        ];
    }
}
