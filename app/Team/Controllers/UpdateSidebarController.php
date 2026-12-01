<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Team\FormRequests\UpdateSidebarFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateSidebarController
{
    public function __invoke(UpdateSidebarFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
