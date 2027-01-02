<?php

declare(strict_types=1);

namespace App\AiConnection;

use App\AiConnection\Actions\FindAiConnection;
use App\Shared\Types;
use App\Team\Actions\FindTeam;
use App\Team\Team;
use App\User\UserEloquentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Passport\Client;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use UnexpectedValueException;

/**
 * The page that asks someone whether an AI app may work in one of their teams.
 */
final class ConnectAiAppPage
{
    /**
     * Which app the page last asked about, and the token its answer must
     * bring, kept in the session.
     */
    private const string ASKED = 'connect_ai_app';

    /**
     * The page, from what Passport has to show on it.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function fromPassport(array $parameters): HttpResponse
    {
        ['client' => $client, 'user' => $user, 'request' => $request] = $parameters;

        if (! $client instanceof Client || ! $user instanceof UserEloquentModel || ! $request instanceof Request) {
            throw new UnexpectedValueException('Passport did not say which app is asking whom.');
        }

        return self::render($client, $user, $request, Types::string($parameters['authToken']))->toResponse($request);
    }

    private static function render(Client $client, UserEloquentModel $user, Request $request, string $authToken): Response
    {
        $request->session()->put(self::ASKED, ['auth_token' => $authToken, 'client_id' => Types::string($client->getKey())]);

        $teams = FindTeam::allForMember($user->id);
        $connection = FindAiConnection::forApp(Types::string($client->getKey()), $user->id);
        $allowed = $teams->filter(fn (Team $team): bool => $team->getAllowsAiApps()->toBoolean());
        $preferredId = $connection->getTeamId()->toNullableString() ?? $user->current_team_id;
        $preferred = $allowed->first(fn (Team $team): bool => $team->getId()->equalsTo($preferredId));
        $selected = $preferred->isNull() ? $allowed->first() : $preferred;

        return Inertia::render('auth/connect-ai-app', [
            'appName' => $client->name,
            'returnsTo' => self::returnsTo(Types::nullableString($request->query('redirect_uri')) ?? Types::string(Arr::first($client->redirect_uris))),
            'email' => $user->email,
            'authToken' => $authToken,
            // The answer leaves for the app's own address, which only a plain
            // form can follow, and that needs the token itself.
            'csrfToken' => $request->session()->token(),
            'teams' => $teams
                ->map(fn (Team $team): array => [
                    'id' => $team->getId()->toString(),
                    'name' => $team->getName()->toString(),
                    'allows_ai_apps' => $team->getAllowsAiApps()->toBoolean(),
                ])
                ->values()
                ->all(),
            'selectedTeamId' => $selected->getId()->toNullableString(),
            // As they left it when they connected this app before.
            'canWrite' => $connection->getCanWrite()->toBoolean(),
        ]);
    }

    /**
     * The app this answer is about, or null when it isn't an answer to what
     * the page last asked. The form isn't asked which app it is.
     */
    public static function answeredClientId(Request $request): ?string
    {
        $asked = $request->session()->get(self::ASKED);

        return is_array($asked) && $asked['auth_token'] === $request->input('auth_token')
            ? Types::string($asked['client_id'])
            : null;
    }

    /**
     * Where the app is, as far as anyone can tell: the address people are
     * sent back to. A name can be made up, this can't.
     *
     * @return array{address: string, is_this_computer: bool}
     */
    private static function returnsTo(string $redirectUri): array
    {
        $parts = parse_url($redirectUri);
        $scheme = is_array($parts) ? ($parts['scheme'] ?? '') : '';
        $host = is_array($parts) ? ($parts['host'] ?? '') : '';
        $isWeb = in_array($scheme, ['http', 'https'], true);

        return [
            'address' => $isWeb ? $host : "{$scheme}://{$host}",
            'is_this_computer' => ! $isWeb || in_array($host, ['localhost', '127.0.0.1', '[::1]'], true),
        ];
    }
}
