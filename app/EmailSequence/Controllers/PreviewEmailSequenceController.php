<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailSequence\FormRequests\PreviewEmailSequenceFormRequest;
use Illuminate\Http\JsonResponse;

final class PreviewEmailSequenceController
{
    public function __invoke(PreviewEmailSequenceFormRequest $request): JsonResponse
    {
        return $request->process();
    }
}
