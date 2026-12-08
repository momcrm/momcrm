<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\Lead\FormRequests\DeleteLeadFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteLeadController
{
    public function __invoke(DeleteLeadFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
