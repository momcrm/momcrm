<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\FormRequests\SendEmailBroadcastFormRequest;
use Illuminate\Http\RedirectResponse;

final class SendEmailBroadcastController
{
    public function __invoke(SendEmailBroadcastFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
