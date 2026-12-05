<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\Customer\FormRequests\PatchCustomerFormRequest;
use Illuminate\Http\RedirectResponse;

final class PatchCustomerController
{
    public function __invoke(PatchCustomerFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
