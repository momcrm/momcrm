<?php

declare(strict_types=1);

namespace App\Auth\Controllers;

use App\Auth\FormRequests\ConfirmWithCodeFormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class ConfirmWithCodeController
{
    public function __invoke(ConfirmWithCodeFormRequest $request): JsonResponse|RedirectResponse
    {
        return $request->process();
    }
}
