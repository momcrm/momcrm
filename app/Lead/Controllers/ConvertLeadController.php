<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\Lead\FormRequests\ConvertLeadFormRequest;
use Illuminate\Http\RedirectResponse;

final class ConvertLeadController
{
    public function __invoke(ConvertLeadFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
