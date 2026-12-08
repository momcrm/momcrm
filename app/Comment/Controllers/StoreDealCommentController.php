<?php

declare(strict_types=1);

namespace App\Comment\Controllers;

use App\Comment\FormRequests\StoreDealCommentFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreDealCommentController
{
    public function __invoke(StoreDealCommentFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
