<?php

declare(strict_types=1);

namespace App\LeadForm\Controllers;

use App\LeadForm\FormRequests\RegenerateLeadFormTokenFormRequest;
use Illuminate\Http\RedirectResponse;

final class RegenerateLeadFormTokenController
{
    public function __invoke(RegenerateLeadFormTokenFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
