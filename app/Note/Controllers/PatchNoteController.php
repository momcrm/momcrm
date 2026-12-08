<?php

declare(strict_types=1);

namespace App\Note\Controllers;

use App\Note\FormRequests\PatchNoteFormRequest;
use Illuminate\Http\RedirectResponse;

final class PatchNoteController
{
    public function __invoke(PatchNoteFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
