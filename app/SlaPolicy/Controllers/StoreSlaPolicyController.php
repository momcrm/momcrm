<?php

declare(strict_types=1);

namespace App\SlaPolicy\Controllers;

use App\SlaPolicy\FormRequests\StoreSlaPolicyFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreSlaPolicyController
{
    public function __invoke(StoreSlaPolicyFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
