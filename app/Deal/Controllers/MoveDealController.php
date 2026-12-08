<?php

declare(strict_types=1);

namespace App\Deal\Controllers;

use App\Deal\FormRequests\MoveDealFormRequest;
use Illuminate\Http\RedirectResponse;

final class MoveDealController
{
    public function __invoke(MoveDealFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
