<?php

declare(strict_types=1);

namespace App\Comment\Controllers;

use App\Comment\FormRequests\StoreLeadCommentFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreLeadCommentController
{
    public function __invoke(StoreLeadCommentFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
