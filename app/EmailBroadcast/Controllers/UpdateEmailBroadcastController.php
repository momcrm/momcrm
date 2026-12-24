<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\FormRequests\UpdateEmailBroadcastFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateEmailBroadcastController
{
    public function __invoke(UpdateEmailBroadcastFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
