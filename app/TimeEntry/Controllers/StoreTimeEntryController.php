<?php

declare(strict_types=1);

namespace App\TimeEntry\Controllers;

use App\TimeEntry\FormRequests\StoreTimeEntryFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreTimeEntryController
{
    public function __invoke(StoreTimeEntryFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
