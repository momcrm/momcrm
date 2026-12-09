<?php

declare(strict_types=1);

namespace App\User\Controllers;

use App\User\FormRequests\ResendEmailChangeCodeFormRequest;
use Illuminate\Http\RedirectResponse;

final class ResendEmailChangeCodeController
{
    public function __invoke(ResendEmailChangeCodeFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
