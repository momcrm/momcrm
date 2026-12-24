<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcastRecipient\Actions\FindEmailBroadcastRecipient;
use App\EmailBroadcastRecipient\Actions\MarkEmailBroadcastRecipient;
use Illuminate\Http\Response;

/**
 * The picture at the end of a broadcast's email. A mail program loading it
 * says the recipient opened the email, which is kept; the picture itself
 * is one see-through dot. It answers the same whoever asks, so it tells
 * nobody whether a token is a real one.
 */
final class TrackEmailBroadcastOpenController
{
    /**
     * A see-through GIF of one dot.
     */
    private const string PICTURE = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function __invoke(string $token): Response
    {
        $recipient = FindEmailBroadcastRecipient::byToken($token);

        if ($recipient->isNotNull()) {
            MarkEmailBroadcastRecipient::opened($recipient);
        }

        return response((string) base64_decode(self::PICTURE, true), 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
