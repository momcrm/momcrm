<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Controllers;

use App\EmailSequenceStep\FormRequests\DeleteEmailSequenceStepFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteEmailSequenceStepController
{
    public function __invoke(DeleteEmailSequenceStepFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
