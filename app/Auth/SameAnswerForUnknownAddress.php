<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * What "Forgot password" answers when no reset link was sent, because nobody
 * has the address or one was sent a moment ago: the same as when one was.
 * The form then does not reveal who uses MomCRM.
 */
final class SameAnswerForUnknownAddress implements FailedPasswordResetLinkRequestResponse
{
    public function toResponse($request): Response
    {
        $status = trans(Password::RESET_LINK_SENT);

        return $request->wantsJson()
            ? new JsonResponse(['message' => $status], 200)
            : back()->with('status', $status);
    }
}
