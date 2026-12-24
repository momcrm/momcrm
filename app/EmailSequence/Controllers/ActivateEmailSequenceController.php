<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailSequence\FormRequests\ActivateEmailSequenceFormRequest;
use Illuminate\Http\RedirectResponse;

final class ActivateEmailSequenceController
{
    public function __invoke(ActivateEmailSequenceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
