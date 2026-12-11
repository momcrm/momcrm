<?php

declare(strict_types=1);

namespace App\MailboxMessage;

use App\Contact\Actions\FindContact;
use App\Mailbox\Actions\FindMailbox;
use App\Mailbox\Mailbox;
use App\Ticket\Ticket;

/**
 * How a reply on a ticket reaches the customer: who it goes to, and which of
 * the team's mailboxes sends it.
 *
 * It goes to whoever wrote in, or else to the ticket's contact, unless the
 * person replying typed other addresses, and is copied to anyone they typed
 * as Cc. It is sent from the mailbox the ticket came in through, or else from
 * the first mailbox the team has connected.
 */
final readonly class TicketReplyRoute
{
    /**
     * @param  list<string>  $recipients  everyone the reply goes to
     * @param  list<string>  $cc  everyone it is copied to, none of them a recipient too
     */
    private function __construct(
        public ?string $to,
        public Mailbox $mailbox,
        public array $recipients,
        public array $cc = [],
    ) {}

    public static function forTicket(Ticket $ticket): self
    {
        $teamId = $ticket->getTeamId()->toString();
        $to = $ticket->getRequesterEmail()->toNullableString()
            ?? FindContact::byIdForTeam($ticket->getContactId()->toNullableString(), $teamId)->getEmail()->toNullableString();
        $to = $to === null ? '' : mb_strtolower(mb_trim($to));

        $to = $to === '' ? null : $to;

        return new self(
            $to,
            FindMailbox::toSendFromForTeam($ticket->getMailboxId()->toNullableString(), $teamId),
            $to === null ? [] : [$to],
        );
    }

    /**
     * The same reply sent to the addresses someone typed instead.
     *
     * @param  list<string>  $addresses
     */
    public function sendingTo(array $addresses): self
    {
        $recipients = self::addresses($addresses);

        return new self($recipients[0] ?? null, $this->mailbox, $recipients, array_values(array_diff($this->cc, $recipients)));
    }

    /**
     * The same reply, copied to these addresses as well.
     *
     * @param  list<string>  $addresses
     */
    public function copying(array $addresses): self
    {
        return new self($this->to, $this->mailbox, $this->recipients, array_values(array_diff(self::addresses($addresses), $this->recipients)));
    }

    /**
     * Whether a reply can be sent at all.
     */
    public function isOpen(): bool
    {
        return $this->recipients !== [] && $this->mailbox->isNotNull();
    }

    /**
     * For the comment box, which says who a reply goes to and where from.
     *
     * @return array{to: ?string, from: ?string}
     */
    public function toArray(): array
    {
        return [
            'to' => $this->to,
            'from' => $this->mailbox->getAddress()->toNullableString(),
        ];
    }

    /**
     * Addresses in lower case, each once, without the empty ones.
     *
     * @param  list<string>  $addresses
     * @return list<string>
     */
    private static function addresses(array $addresses): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn (string $address): string => mb_strtolower(mb_trim($address)), $addresses),
            fn (string $address): bool => $address !== '',
        )));
    }
}
