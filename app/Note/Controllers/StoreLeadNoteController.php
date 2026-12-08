<?php

declare(strict_types=1);

namespace App\Note\Controllers;

use App\Note\FormRequests\StoreLeadNoteFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreLeadNoteController
{
    public function __invoke(StoreLeadNoteFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
