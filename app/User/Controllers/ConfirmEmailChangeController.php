<?php

declare(strict_types=1);

namespace App\User\Controllers;

use App\User\FormRequests\ConfirmEmailChangeFormRequest;
use Illuminate\Http\RedirectResponse;

final class ConfirmEmailChangeController
{
    public function __invoke(ConfirmEmailChangeFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
