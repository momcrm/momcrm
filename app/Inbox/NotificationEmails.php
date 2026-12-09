<?php

declare(strict_types=1);

namespace App\Inbox;

use App\Mailbox\Actions\FindMailbox;
use App\User\User;
use App\User\UserEloquentModel;

/**
 * Which kinds of inbox notification someone is also emailed. Until they
 * choose, it is the ones that ask something of them: new tickets, mentions,
 * assignments and direct messages.
 *
 * Someone whose address is a mailbox of one of their own teams is never
 * emailed: the email would come back in as a ticket, which would notify them
 * again. A mailbox of a team they are not in changes nothing, so no other
 * team can silence them by connecting their address as its mailbox; mail the
 * app sends is ignored when a mailbox reads it, whichever team's it is.
 */
final class NotificationEmails
{
    /**
     * @return list<InboxKindEnum>
     */
    public static function defaults(): array
    {
        return [InboxKindEnum::NewTicket, InboxKindEnum::Mention, InboxKindEnum::Assignment, InboxKindEnum::Message];
    }

    /**
     * @return list<InboxKindEnum>
     */
    public static function kindsFor(User $user): array
    {
        if ($user->getEmailedNotifications()->isNull()) {
            return self::defaults();
        }

        $chosen = $user->getEmailedNotifications()->toArray();

        return array_values(array_filter(
            InboxKindEnum::cases(),
            fn (InboxKindEnum $kind): bool => in_array($kind->value, $chosen, true),
        ));
    }

    public static function isWantedBy(UserEloquentModel $user, InboxKindEnum $kind): bool
    {
        return in_array($kind, self::kindsFor(User::fromEloquentModel($user)), true)
            && ! self::isMailboxOfTheirTeam($user);
    }

    private static function isMailboxOfTheirTeam(UserEloquentModel $user): bool
    {
        $mailbox = FindMailbox::byAddress($user->email);

        return $mailbox->isNotNull()
            && $user->teams()->whereKey($mailbox->getTeamId()->toString())->exists();
    }
}
