<?php

declare(strict_types=1);

namespace App\Release\Controllers;

use App\Release\FormRequests\DisconnectUpdateHostFormRequest;
use App\Release\UpdateMethodEnum;
use Illuminate\Http\RedirectResponse;

final class DisconnectUpdateHostController
{
    public function __invoke(DisconnectUpdateHostFormRequest $request, UpdateMethodEnum $method): RedirectResponse
    {
        return $request->process($method);
    }
}
