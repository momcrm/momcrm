<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Controllers;

use App\EmailSequenceStep\FormRequests\SendTestEmailSequenceStepFormRequest;
use Illuminate\Http\RedirectResponse;

final class SendTestEmailSequenceStepController
{
    public function __invoke(SendTestEmailSequenceStepFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
