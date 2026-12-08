<?php

declare(strict_types=1);

namespace App\Attachment\Controllers;

use App\Attachment\FormRequests\StoreLeadAttachmentFormRequest;
use Illuminate\Http\RedirectResponse;

final class StoreLeadAttachmentController
{
    public function __invoke(StoreLeadAttachmentFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
