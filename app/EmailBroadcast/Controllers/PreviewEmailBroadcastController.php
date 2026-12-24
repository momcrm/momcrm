<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\FormRequests\PreviewEmailBroadcastFormRequest;
use Illuminate\Http\JsonResponse;

final class PreviewEmailBroadcastController
{
    public function __invoke(PreviewEmailBroadcastFormRequest $request): JsonResponse
    {
        return $request->process();
    }
}
