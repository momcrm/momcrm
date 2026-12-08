<?php

declare(strict_types=1);

namespace App\LeadForm\Controllers;

use App\LeadForm\FormRequests\SubmitLeadFormFormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class SubmitLeadFormController
{
    public function __invoke(SubmitLeadFormFormRequest $request): JsonResponse|RedirectResponse
    {
        return $request->process();
    }
}
