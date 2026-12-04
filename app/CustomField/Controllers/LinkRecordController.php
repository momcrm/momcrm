<?php

declare(strict_types=1);

namespace App\CustomField\Controllers;

use App\CustomField\FormRequests\LinkRecordFormRequest;
use Illuminate\Http\JsonResponse;

final class LinkRecordController
{
    public function __invoke(LinkRecordFormRequest $request): JsonResponse
    {
        return $request->process();
    }
}
