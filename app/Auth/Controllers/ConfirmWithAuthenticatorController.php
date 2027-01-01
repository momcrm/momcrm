<?php

declare(strict_types=1);

namespace App\Auth\Controllers;

use App\Auth\FormRequests\ConfirmWithAuthenticatorFormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class ConfirmWithAuthenticatorController
{
    public function __invoke(ConfirmWithAuthenticatorFormRequest $request): JsonResponse|RedirectResponse
    {
        return $request->process();
    }
}
