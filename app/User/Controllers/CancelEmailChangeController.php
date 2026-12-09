<?php

declare(strict_types=1);

namespace App\User\Controllers;

use App\User\FormRequests\CancelEmailChangeFormRequest;
use Illuminate\Http\RedirectResponse;

final class CancelEmailChangeController
{
    public function __invoke(CancelEmailChangeFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
