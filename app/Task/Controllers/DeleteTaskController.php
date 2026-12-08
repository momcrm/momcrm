<?php

declare(strict_types=1);

namespace App\Task\Controllers;

use App\Task\FormRequests\DeleteTaskFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteTaskController
{
    public function __invoke(DeleteTaskFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
