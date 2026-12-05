<?php

declare(strict_types=1);

namespace App\Contact\Controllers;

use App\Contact\FormRequests\PatchContactFormRequest;
use Illuminate\Http\RedirectResponse;

final class PatchContactController
{
    public function __invoke(PatchContactFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
