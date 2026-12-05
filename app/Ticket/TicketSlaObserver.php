<?php

declare(strict_types=1);

namespace App\Ticket;

use App\SlaPolicy\TicketSla;

/**
 * Times a ticket against its company's SLA when it is raised, and again when
 * its priority, company or parent changes.
 */
final class TicketSlaObserver
{
    public function saving(TicketEloquentModel $ticket): void
    {
        if ($ticket->exists && ! $ticket->isDirty(TicketSla::TIMED_BY)) {
            return;
        }

        TicketSla::apply($ticket);
    }
}
