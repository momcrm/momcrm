<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Mail;

use App\EmailBroadcast\EmailBroadcastEmail;
use App\EmailBroadcast\Ses\SesMarketing;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * A broadcast on its way to one person. It comes from the
 * installation's address for marketing emails under the team's name, and
 * answers go to the address the team gave. Mail programs are told where to unsubscribe the person in one
 * click, which the large mail services ask of anyone who sends in bulk.
 */
final class EmailBroadcastMail extends Mailable
{
    /**
     * @param  ?string  $oneClickUrl  where a mail program unsubscribes the person; none for a test
     * @param  ?string  $recipientId  which of a broadcast's recipients, or of a sequence's emails, it is, so a bounce can be put to it
     */
    public function __construct(
        public readonly EmailBroadcastEmail $email,
        public readonly string $sender,
        public readonly string $teamId,
        public readonly ?string $replyToAddress = null,
        public readonly ?string $oneClickUrl = null,
        public readonly ?string $recipientId = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(MarketingMailer::fromAddress(), $this->sender),
            replyTo: $this->replyToAddress === null ? [] : [new Address($this->replyToAddress, $this->sender)],
            subject: $this->email->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'broadcasts.html',
            text: 'broadcasts.text',
            with: ['html' => $this->email->html, 'text' => $this->email->text],
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            ...SesMarketing::headers($this->teamId, $this->recipientId),
            ...$this->oneClickUrl === null ? [] : [
                'List-Unsubscribe' => "<{$this->oneClickUrl}>",
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        ]);
    }
}
