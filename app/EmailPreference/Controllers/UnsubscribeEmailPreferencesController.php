<?php

declare(strict_types=1);

namespace App\EmailPreference\Controllers;

use App\EmailPreference\FormRequests\UnsubscribeEmailPreferencesFormRequest;
use Illuminate\Http\Response;

final class UnsubscribeEmailPreferencesController
{
    public function __invoke(UnsubscribeEmailPreferencesFormRequest $request): Response
    {
        return $request->process();
    }
}
