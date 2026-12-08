<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\Lead\FormRequests\PatchLeadFormRequest;
use Illuminate\Http\RedirectResponse;

final class PatchLeadController
{
    public function __invoke(PatchLeadFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
