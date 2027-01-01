<?php

declare(strict_types=1);

namespace App\Auth\Middleware;

use App\Auth\RecentConfirmation;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only when whoever sent it confirmed it's them in the
 * last few minutes. Runs as `password.confirm`, in place of Laravel's.
 */
final class RequireRecentConfirmation
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (RecentConfirmation::has($request)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return new JsonResponse(['message' => __("Confirm it's you, then try again.")], Response::HTTP_LOCKED);
        }

        return RecentConfirmation::ask();
    }
}
