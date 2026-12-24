<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailSequence\FormRequests\StoreEmailSequenceFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreEmailSequenceController
{
    public function __invoke(StoreEmailSequenceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
