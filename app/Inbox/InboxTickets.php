<?php

declare(strict_types=1);

namespace App\Inbox;

use App\Attachment\Actions\FindAttachment;
use App\Customer\CustomerEloquentModel;
use App\Shared\MorphMapKeyEnum;
use App\Shared\Types;
use App\Team\Scopes\CurrentTeamScope;
use App\Ticket\Properties\TeamId;
use App\Ticket\TicketEloquentModel;
use App\Ticket\TicketRelationship;
use App\User\UserEloquentModel;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * What the inbox's list says about the tickets its notifications are about,
 * as they are now: a notification only stores how things were when it was
 * sent.
 */
final class InboxTickets
{
    /**
     * The notifications' tickets by id, leaving out those that are gone or
     * that the person can no longer see.
     *
     * @param  Collection<int, DatabaseNotification>  $notifications
     * @return array<string, array{customer_name: ?string, assignee_name: ?string, has_files: bool}>
     */
    public static function for(UserEloquentModel $user, Collection $notifications): array
    {
        $ids = $notifications
            ->map(fn (DatabaseNotification $notification): string => self::idFrom($notification))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return [];
        }

        $withFiles = FindAttachment::idsWithFiles(MorphMapKeyEnum::Ticket, $ids);

        return TicketEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->where(TeamId::getDatabaseTableColumnName(), $user->current_team_id)
            ->with([TicketRelationship::Customer->value, TicketRelationship::Assignee->value])
            ->whereKey($ids)
            ->get()
            ->mapWithKeys(function (TicketEloquentModel $ticket) use ($withFiles): array {
                $customer = $ticket->getRelationValue(TicketRelationship::Customer->value);
                $assignee = $ticket->getRelationValue(TicketRelationship::Assignee->value);

                return [$ticket->id => [
                    'customer_name' => $customer instanceof CustomerEloquentModel ? $customer->name : null,
                    'assignee_name' => $assignee instanceof UserEloquentModel ? $assignee->name : null,
                    'has_files' => in_array($ticket->id, $withFiles, true),
                ]];
            })
            ->all();
    }

    /**
     * The id of the ticket a notification is about, or an empty string when
     * it is about something else.
     */
    public static function idFrom(DatabaseNotification $notification): string
    {
        return ($notification->data['subject_type'] ?? null) === 'ticket'
            ? Types::string($notification->data['subject_id'] ?? '')
            : '';
    }
}
