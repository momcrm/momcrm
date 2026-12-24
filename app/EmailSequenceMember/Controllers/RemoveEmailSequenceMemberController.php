<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Controllers;

use App\EmailSequenceMember\FormRequests\RemoveEmailSequenceMemberFormRequest;
use Illuminate\Http\RedirectResponse;

final class RemoveEmailSequenceMemberController
{
    public function __invoke(RemoveEmailSequenceMemberFormRequest $request): RedirectResponse
    {
        return $request->process();
    }
}
