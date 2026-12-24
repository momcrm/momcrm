<?php

declare(strict_types=1);

namespace App\Segment\Controllers;

use App\Segment\FormRequests\DeleteSegmentFormRequest;
use Illuminate\Http\RedirectResponse;

final class DeleteSegmentController
{
    public function __invoke(DeleteSegmentFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
