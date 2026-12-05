<?php

declare(strict_types=1);

namespace App\SlaPolicy\Controllers;

use App\SlaPolicy\FormRequests\DeleteSlaPolicyFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteSlaPolicyController
{
    public function __invoke(DeleteSlaPolicyFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
