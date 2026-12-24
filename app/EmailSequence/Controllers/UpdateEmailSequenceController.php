<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailSequence\FormRequests\UpdateEmailSequenceFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateEmailSequenceController
{
    public function __invoke(UpdateEmailSequenceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
