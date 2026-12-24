<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\EmailBroadcastTracking;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where a link in a marketing email leads first: it keeps that the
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

        if (! EmailBroadcastTracking::isSigned($token, $url, $request->string('s')->toString()) || ! EmailBroadcastTracking::clicked($token)) {
            throw CouldNotFindEmailBroadcast::notFound();
        }

        return redirect()->away($url);
    }
}
