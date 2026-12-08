<?php

declare(strict_types=1);

namespace App\Task\Controllers;

use App\Task\FormRequests\PatchTaskFormRequest;
use Illuminate\Http\RedirectResponse;

final class PatchTaskController
{
    public function __invoke(PatchTaskFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
