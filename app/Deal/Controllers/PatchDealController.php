<?php

declare(strict_types=1);

namespace App\Deal\Controllers;

use App\Deal\FormRequests\PatchDealFormRequest;
use Illuminate\Http\RedirectResponse;

final class PatchDealController
{
    public function __invoke(PatchDealFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
