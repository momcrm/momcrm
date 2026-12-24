<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailSequence\FormRequests\PauseEmailSequenceFormRequest;
use Illuminate\Http\RedirectResponse;

final class PauseEmailSequenceController
{
    public function __invoke(PauseEmailSequenceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
