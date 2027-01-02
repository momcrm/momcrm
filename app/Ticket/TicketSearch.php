<?php

declare(strict_types=1);

namespace App\Ticket;

use App\MailboxMessage\MailboxMessageDirectionEnum;
use App\MailboxMessage\MailboxMessageEloquentModel;
use App\MailboxMessage\Properties\CommentId;
use App\MailboxMessage\Properties\ConnectorType;
use App\MailboxMessage\Properties\Direction;
use App\MailboxMessage\Properties\TicketId;
use App\Team\Scopes\CurrentTeamScope;
use App\Ticket\Properties\Id;
use App\Ticket\Properties\Number;
use App\Ticket\Properties\Title;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows a ticket query to a search on the title or the ticket number.
 */
final class TicketSearch
{
    /**
     * @param  Builder<TicketEloquentModel>  $query
     * @param  ?string  $unsearchedConnectorType  A kind of account whose emails' subjects stay out of it: tickets they opened are found by their number only.
     */
    public static function narrow(Builder $query, string $search, ?string $unsearchedConnectorType = null): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where(Title::getDatabaseTableColumnName(), 'ilike', "%{$search}%")
                ->when($unsearchedConnectorType, fn (Builder $query, string $connectorType) => $query
                    ->whereNotIn(Id::getDatabaseTableColumnName(), self::ticketIdsOpenedThrough($connectorType))))
            ->when(Ticket::numberIn($search), fn (Builder $query, int $number) => $query->orWhere(Number::getDatabaseTableColumnName(), $number)));
    }

    /**
     * The tickets opened by an email that a kind of account took in.
     *
     * @return Builder<MailboxMessageEloquentModel>
     */
    private static function ticketIdsOpenedThrough(string $connectorType): Builder
    {
        return MailboxMessageEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->select(TicketId::getDatabaseTableColumnName())
            ->whereNotNull(TicketId::getDatabaseTableColumnName())
            ->whereNull(CommentId::getDatabaseTableColumnName())
            ->where(Direction::getDatabaseTableColumnName(), MailboxMessageDirectionEnum::Inbound->value)
            ->where(ConnectorType::getDatabaseTableColumnName(), $connectorType);
    }
}
