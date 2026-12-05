<?php

declare(strict_types=1);

namespace App\TimeEntry\Controllers;

use App\TimeEntry\FormRequests\DeleteTimeEntryFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteTimeEntryController
{
    public function __invoke(DeleteTimeEntryFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
