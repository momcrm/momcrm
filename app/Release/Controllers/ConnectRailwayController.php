<?php

declare(strict_types=1);

namespace App\Release\Controllers;

use App\Release\FormRequests\ConnectRailwayFormRequest;
use Illuminate\Http\RedirectResponse;

final class ConnectRailwayController
{
    public function __invoke(ConnectRailwayFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
