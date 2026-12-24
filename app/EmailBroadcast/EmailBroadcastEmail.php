<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

/**
 * A broadcast as it goes to one person: its subject and its body as HTML
 * and as plain text, with that person's own details in the merge fields.
 */
final readonly class EmailBroadcastEmail
{
    public function __construct(
        public string $subject,
        public string $html,
        public string $text,
    ) {}
}
