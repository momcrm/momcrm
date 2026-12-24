<?php

declare(strict_types=1);

namespace App\EmailPreference\Controllers;

use App\EmailPreference\FormRequests\UpdateLeadEmailPreferenceFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateLeadEmailPreferenceController
{
    public function __invoke(UpdateLeadEmailPreferenceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
