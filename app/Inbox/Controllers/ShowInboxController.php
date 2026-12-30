<?php

declare(strict_types=1);

namespace App\Inbox\Controllers;

use App\Deal\Actions\FindDeal;
use App\Deal\DealListPage;
use App\Inbox\Actions\FindNotifications;
use App\Inbox\Events\InboxChanged;
use App\Inbox\InboxKindEnum;
use App\Ticket\Actions\FindTicket;
use App\Ticket\TicketDrawer;
use App\User\UserEloquentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The inbox: notifications on the left, by kind, the conversation on the
 * selected ticket (`?ticket=`) in the middle, and who and what it is about on
 * the right. The notifications and the ticket reload as they change.
 */
final class ShowInboxController
{
    public function __invoke(Request $request): Response
    {
        /** @var UserEloquentModel $user */
        $user = $request->user();
        $kind = InboxKindEnum::tryFrom($request->string('kind')->toString());
        $unreadOnly = $request->boolean('unread');
        $search = $request->string('search')->trim()->toString() ?: null;

        return Inertia::render('inbox', [
            'notifications' => InboxChanged::liveFor($user->id, fn (): Collection => FindNotifications::forUser($user, $kind, $unreadOnly, $search)),
            'counts' => InboxChanged::liveFor($user->id, fn (): array => FindNotifications::unreadCounts($user)),
            'filters' => ['kind' => $kind?->value, 'unread' => $unreadOnly, 'search' => $search],
            ...TicketDrawer::options((string) $user->current_team_id, $user->id),
            'selected' => TicketDrawer::forRequest($request),
            'openDeal' => fn (): ?array => self::openDeal($request, $user),
        ]);
    }

    /**
     * The open deal with the selected ticket's contact or company, if any.
     *
     * @return array<string, mixed>|null
     */
    private static function openDeal(Request $request, UserEloquentModel $user): ?array
    {
        $teamId = (string) $user->current_team_id;
        $id = $request->query(TicketDrawer::QUERY_KEY);
        $ticket = FindTicket::byIdForTeam(is_string($id) && Str::isUuid($id) ? $id : null, $teamId);

        if ($ticket->isNull()) {
            return null;
        }

        $deal = FindDeal::openFor($ticket->getCustomerId()->toNullableString(), $ticket->getContactId()->toNullableString(), $teamId);

        return $deal->isNull() ? null : DealListPage::listItem($deal, FindDeal::partyNamesForTeam($teamId, [$deal]));
    }
}
