<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\Lead\FormRequests\MoveLeadFormRequest;
use Illuminate\Http\RedirectResponse;

final class MoveLeadController
{
    public function __invoke(MoveLeadFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
