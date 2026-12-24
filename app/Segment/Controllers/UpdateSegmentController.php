<?php

declare(strict_types=1);

namespace App\Segment\Controllers;

use App\Segment\FormRequests\UpdateSegmentFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateSegmentController
{
    public function __invoke(UpdateSegmentFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
