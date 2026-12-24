<?php

declare(strict_types=1);

namespace App\EmailPreference\Controllers;

use App\EmailPreference\FormRequests\StoreContactEmailPreferenceLinkFormRequest;
use Illuminate\Http\JsonResponse;

final class StoreContactEmailPreferenceLinkController
{
    public function __invoke(StoreContactEmailPreferenceLinkFormRequest $request): JsonResponse
    {
        return $request->process();
    }
}
