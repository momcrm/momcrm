<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Team\FormRequests\DeleteTeamLogoFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteTeamLogoController
{
    public function __invoke(DeleteTeamLogoFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
