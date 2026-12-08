<?php

declare(strict_types=1);

namespace App\Task\Controllers;

use App\Task\FormRequests\StoreDealTaskFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreDealTaskController
{
    public function __invoke(StoreDealTaskFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
