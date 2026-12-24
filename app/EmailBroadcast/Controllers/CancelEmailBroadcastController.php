<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\FormRequests\CancelEmailBroadcastFormRequest;
use Illuminate\Http\RedirectResponse;

final class CancelEmailBroadcastController
{
    public function __invoke(CancelEmailBroadcastFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
