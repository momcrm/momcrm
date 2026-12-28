<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Team\FormRequests\UpdateTeamLogoFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateTeamLogoController
{
    public function __invoke(UpdateTeamLogoFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
