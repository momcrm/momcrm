<?php

declare(strict_types=1);

namespace App\EmailPreference\Controllers;

use App\EmailPreference\FormRequests\UpdateEmailPreferencesFormRequest;
use Illuminate\Http\RedirectResponse;

final class UpdateEmailPreferencesController
{
    public function __invoke(UpdateEmailPreferencesFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
