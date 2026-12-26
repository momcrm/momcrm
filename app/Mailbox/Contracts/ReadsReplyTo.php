<?php

declare(strict_types=1);

namespace App\Mailbox\Contracts;

/**
 * What a mail client implements when it can tell who an email asks to be
 * answered at, for one that was sent on someone's behalf: a website's contact
 * form sends from the website's address, and names its visitor here.
 */
interface ReadsReplyTo
{
    /**
     * The first address in the email's Reply-To header; null when it has none
     * or is no longer in the mailbox.
     *
     * @return array{name: ?string, address: string}|null
     */
    public function replyTo(string $messageId): ?array;
}
