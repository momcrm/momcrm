<?php

declare(strict_types=1);

namespace App\SlaPolicy\Controllers;

use App\SlaPolicy\FormRequests\UpdateSlaPolicyFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateSlaPolicyController
{
    public function __invoke(UpdateSlaPolicyFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
