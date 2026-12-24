<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\FormRequests\DeleteEmailBroadcastFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteEmailBroadcastController
{
    public function __invoke(DeleteEmailBroadcastFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
