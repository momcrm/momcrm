<?php

declare(strict_types=1);

namespace App\EmailPreference\Controllers;

use App\EmailPreference\FormRequests\StoreLeadEmailPreferenceLinkFormRequest;
use Illuminate\Http\JsonResponse;

final class StoreLeadEmailPreferenceLinkController
{
    public function __invoke(StoreLeadEmailPreferenceLinkFormRequest $request): JsonResponse
    {
        return $request->process();
    }
}
