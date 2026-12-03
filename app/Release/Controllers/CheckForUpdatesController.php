<?php

declare(strict_types=1);

namespace App\Release\Controllers;

use App\Release\FormRequests\CheckForUpdatesFormRequest;
use Illuminate\Http\RedirectResponse;

final class CheckForUpdatesController
{
    public function __invoke(CheckForUpdatesFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
