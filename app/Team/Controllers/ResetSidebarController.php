<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Team\FormRequests\ResetSidebarFormRequest;
use Illuminate\Http\RedirectResponse;

final class ResetSidebarController
{
    public function __invoke(ResetSidebarFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
