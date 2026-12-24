<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\FormRequests\SendTestEmailBroadcastFormRequest;
use Illuminate\Http\RedirectResponse;

final class SendTestEmailBroadcastController
{
    public function __invoke(SendTestEmailBroadcastFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
