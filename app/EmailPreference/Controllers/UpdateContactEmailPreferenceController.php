<?php

declare(strict_types=1);

namespace App\EmailPreference\Controllers;

use App\EmailPreference\FormRequests\UpdateContactEmailPreferenceFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateContactEmailPreferenceController
{
    public function __invoke(UpdateContactEmailPreferenceFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
