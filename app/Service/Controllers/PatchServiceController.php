<?php

declare(strict_types=1);

namespace App\Service\Controllers;

use App\Service\FormRequests\PatchServiceFormRequest;
use Illuminate\Http\RedirectResponse;

final class PatchServiceController
{
    public function __invoke(PatchServiceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
