<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\EmailBroadcastTracking;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use App\EmailBroadcastRecipient\Actions\FindEmailBroadcastRecipient;
use App\EmailBroadcastRecipient\Actions\MarkEmailBroadcastRecipient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where a link in a broadcast's email leads first: it keeps that the
 * recipient followed it, then sends them on to where the link pointed. It
 * only sends anyone on to an address the app signed when it wrote the
 * email, so it cannot be used to make a link to somewhere else look like
 * ours.
 */
final class TrackEmailBroadcastClickController
{
    /**
     * @throws CouldNotFindEmailBroadcast
     */
    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $url = $request->string('u')->toString();
        $recipient = FindEmailBroadcastRecipient::byToken($token);

        if ($recipient->isNull() || ! EmailBroadcastTracking::isSigned($token, $url, $request->string('s')->toString())) {
            throw CouldNotFindEmailBroadcast::notFound();
        }

        MarkEmailBroadcastRecipient::clicked($recipient);

        return redirect()->away($url);
    }
}
