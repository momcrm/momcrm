<?php

declare(strict_types=1);

namespace App\LeadForm\Controllers;

use App\LeadForm\FormRequests\UpdateLeadFormFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateLeadFormController
{
    public function __invoke(UpdateLeadFormFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
