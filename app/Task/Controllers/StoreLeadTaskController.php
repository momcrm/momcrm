<?php

declare(strict_types=1);

namespace App\Task\Controllers;

use App\Task\FormRequests\StoreLeadTaskFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreLeadTaskController
{
    public function __invoke(StoreLeadTaskFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
