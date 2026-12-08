<?php

declare(strict_types=1);

namespace App\Note\Controllers;

use App\Note\FormRequests\StoreDealNoteFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreDealNoteController
{
    public function __invoke(StoreDealNoteFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
