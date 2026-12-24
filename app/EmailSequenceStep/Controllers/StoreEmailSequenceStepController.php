<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Controllers;

use App\EmailSequenceStep\FormRequests\StoreEmailSequenceStepFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreEmailSequenceStepController
{
    public function __invoke(StoreEmailSequenceStepFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
