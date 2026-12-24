<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\FormRequests\StoreEmailBroadcastFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreEmailBroadcastController
{
    public function __invoke(StoreEmailBroadcastFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
