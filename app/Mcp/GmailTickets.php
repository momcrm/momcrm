<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Connector\Types\Google\GoogleConnector;
use App\MailboxMessage\Actions\FindMailboxMessage;

/**
 * Which tickets and comments came in through a connected Gmail mailbox. What
 * such an email says stays out of AI apps: its subject, its text, who sent it
 * and the names of its files. Google's rules keep Gmail data from companies that
 * may train AI on it, and we can't know what the one behind an app does.
 *
 * It goes by the mailbox the email came through, so it holds after someone
 * edits the ticket, and after the mailbox is disconnected.
 */
final readonly class GmailTickets
{
    public const string CONNECTOR_TYPE = GoogleConnector::KEY;

    /**
     * @param  list<array{ticket_id: string, comment_id: ?string}>  $emails
     */
    private function __construct(private array $emails) {}

    /**
     * @param  list<string>  $ticketIds
     */
    public static function among(array $ticketIds, string $teamId): self
    {
        return new self(FindMailboxMessage::takenInOnTickets($ticketIds, $teamId, self::CONNECTOR_TYPE));
    }

    /**
     * Whether an email from Gmail opened the ticket, so its title and
     * description are that email's.
     */
    public function opened(string $ticketId): bool
    {
        return in_array(['ticket_id' => $ticketId, 'comment_id' => null], $this->emails, true);
    }

    /**
     * Whether any email on the ticket came from Gmail. Its files are kept on
     * the ticket, without saying which email each came with.
     */
    public function reached(string $ticketId): bool
    {
        return in_array($ticketId, array_column($this->emails, 'ticket_id'), true);
    }

    public function wroteComment(string $commentId): bool
    {
        return in_array($commentId, array_column($this->emails, 'comment_id'), true);
    }

    /**
     * A ticket's title for an app, and whether it is left out.
     *
     * @return array{title: ?string, from_gmail: bool}
     */
    public function title(string $ticketId, string $title): array
    {
        $isFromGmail = $this->opened($ticketId);

        return ['title' => $isFromGmail ? null : $title, 'from_gmail' => $isFromGmail];
    }
}
