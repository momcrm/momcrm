<?php

declare(strict_types=1);

namespace App\Environment\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use RuntimeException;

/**
 * The host that keeps the variables (Coolify, Railway) refused or could not
 * be reached. The message is written for the platform admin, and is shown
 * back on the Environment page.
 */
final class CouldNotReachHost extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() && ! $request->inertia()) {
            return response()->json(['message' => $this->getMessage()], 502);
        }

        Inertia::flash('toast', ['type' => 'error', 'message' => $this->getMessage()]);

        return to_route('environment.edit');
    }
}
