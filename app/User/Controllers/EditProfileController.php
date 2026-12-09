<?php

declare(strict_types=1);

namespace App\User\Controllers;

use App\Shared\Types;
use App\User\FormRequests\UpdateProfileFormRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EditProfileController
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'hasPassword' => $request->user()?->hasPassword() ?? false,
            'requestedEmail' => Types::nullableString($request->session()->pull(UpdateProfileFormRequest::REQUESTED_EMAIL)),
            'status' => $request->session()->get('status'),
        ]);
    }
}
