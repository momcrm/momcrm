<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Controllers;

use App\EmailSequenceStep\FormRequests\UpdateEmailSequenceStepFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateEmailSequenceStepController
{
    public function __invoke(UpdateEmailSequenceStepFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
