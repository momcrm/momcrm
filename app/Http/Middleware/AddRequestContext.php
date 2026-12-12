<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Shared\RequestContext;
use App\User\UserEloquentModel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds a request id, the user and their team to Laravel's Context, so every
 * log line (and job dispatched from this request) carries them. The request
 * id is returned in the X-Request-Id header and stored on audit/activity rows.
 */
final class AddRequestContext
{
    public const string HEADER = 'X-Request-Id';

    /**
     * Route and query parameters that are as good as a password.
     *
     * @var list<string>
     */
    private const array SECRET_PARAMETERS = ['token', 'code', 'state', 'signature', 'hash', 'password'];

    private const string HIDDEN = '[hidden]';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = $request->headers->get(self::HEADER);
        $requestId = is_string($incoming) && Str::isUuid($incoming) ? $incoming : Str::uuid7()->toString();

        Context::add(RequestContext::REQUEST_ID, $requestId);
        Context::add(RequestContext::URL, self::urlWithoutSecrets($request));
        Context::add('method', $request->method());

        $user = $request->user();

        if ($user instanceof UserEloquentModel) {
            Context::add(RequestContext::USER_ID, $user->id);
            Context::add(RequestContext::TEAM_ID, $user->current_team_id);
        }

        $response = $next($request);

        $response->headers->set(self::HEADER, $requestId);

        return $response;
    }

    /**
     * The address asked for, with the parts that let someone in left out: an
     * invitation's or password reset's token, a sign-in's code. Every log
     * line of the request carries this, and logs are read by more people
     * than those links were meant for.
     */
    private static function urlWithoutSecrets(Request $request): string
    {
        $url = $request->url();

        foreach ($request->route()?->parameters() ?? [] as $name => $value) {
            if (in_array($name, self::SECRET_PARAMETERS, true) && is_string($value) && $value !== '') {
                $url = str_replace('/'.rawurlencode($value), '/'.self::HIDDEN, $url);
            }
        }

        $query = [];

        foreach ($request->query() as $name => $value) {
            $query[$name] = in_array(mb_strtolower((string) $name), self::SECRET_PARAMETERS, true) ? self::HIDDEN : $value;
        }

        return $query === [] ? $url : $url.'?'.Arr::query($query);
    }
}
