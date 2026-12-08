<?php

declare(strict_types=1);

namespace App\Note\Controllers;

use App\Note\FormRequests\DeleteNoteFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteNoteController
{
    public function __invoke(DeleteNoteFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
