<?php

declare(strict_types=1);

namespace App\Deal\Controllers;

use App\Deal\FormRequests\DeleteDealFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteDealController
{
    public function __invoke(DeleteDealFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
