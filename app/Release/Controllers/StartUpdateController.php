<?php

declare(strict_types=1);

namespace App\Release\Controllers;

use App\Release\FormRequests\StartUpdateFormRequest;
use Illuminate\Http\RedirectResponse;

final class StartUpdateController
{
    public function __invoke(StartUpdateFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
