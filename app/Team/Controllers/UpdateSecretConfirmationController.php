<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Team\FormRequests\UpdateSecretConfirmationFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateSecretConfirmationController
{
    public function __invoke(UpdateSecretConfirmationFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
