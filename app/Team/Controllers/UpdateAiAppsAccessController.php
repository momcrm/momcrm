<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Team\FormRequests\UpdateAiAppsAccessFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateAiAppsAccessController
{
    public function __invoke(UpdateAiAppsAccessFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
