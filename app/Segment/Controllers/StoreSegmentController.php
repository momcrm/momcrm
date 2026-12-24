<?php

declare(strict_types=1);

namespace App\Segment\Controllers;

use App\Segment\FormRequests\StoreSegmentFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreSegmentController
{
    public function __invoke(StoreSegmentFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
