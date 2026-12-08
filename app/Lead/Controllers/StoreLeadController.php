<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\Lead\FormRequests\StoreLeadFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreLeadController
{
    public function __invoke(StoreLeadFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
