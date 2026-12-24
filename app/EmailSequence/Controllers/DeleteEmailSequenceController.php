<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailSequence\FormRequests\DeleteEmailSequenceFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteEmailSequenceController
{
    public function __invoke(DeleteEmailSequenceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
