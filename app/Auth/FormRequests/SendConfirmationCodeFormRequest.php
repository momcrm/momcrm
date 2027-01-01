<?php

declare(strict_types=1);

namespace App\Auth\FormRequests;

use App\EmailCode\Actions\CreateEmailCode;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\EmailCodeRequester;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Emails a code to someone signed in, to confirm it's them.
 */
final class SendConfirmationCodeFormRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function process(): JsonResponse|RedirectResponse
    {
        CreateEmailCode::send((string) $this->user()?->email, EmailCodePurposeEnum::Confirm, EmailCodeRequester::for($this));

        if ($this->expectsJson()) {
            return new JsonResponse(['sent' => true]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('We emailed you a code.')]);

        return back();
    }
}
