<?php

declare(strict_types=1);

namespace App\Deal\Controllers;

use App\Deal\FormRequests\StoreDealFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreDealController
{
    public function __invoke(StoreDealFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
