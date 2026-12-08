<?php

declare(strict_types=1);

namespace App\Attachment\Controllers;

use App\Attachment\FormRequests\StoreDealAttachmentFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreDealAttachmentController
{
    public function __invoke(StoreDealAttachmentFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
