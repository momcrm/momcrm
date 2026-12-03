<?php

declare(strict_types=1);

namespace App\Release\Controllers;

use App\Release\FormRequests\ConnectCoolifyFormRequest;
use Illuminate\Http\RedirectResponse;

final class ConnectCoolifyController
{
    public function __invoke(ConnectCoolifyFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
