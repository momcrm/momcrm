<?php

declare(strict_types=1);

namespace App\Environment;

use App\Environment\Hosts\CoolifyVariables;
use App\Environment\Hosts\RailwayVariables;
use App\Release\UpdateMethodEnum;
use App\UpdateConnection\Actions\FindUpdateConnection;

/**
 * Picks where the Environment page reads and changes variables. A `.env`
 * file wins whenever there is one. Without it — a container, whose host hands
 * it the variables — the host MomCRM was given a token for is used: Coolify,
 * or Railway when MomCRM knows which Railway service it runs as.
 */
final class HostEnvironment
{
    public static function store(EnvironmentFile $file): EnvironmentStore
    {
        return $file->exists() ? $file : (self::connected() ?? $file);
    }

    /**
     * The connected host's variables, if MomCRM has a token for one.
     */
    public static function connected(): ?EnvironmentStore
    {
        $coolify = FindUpdateConnection::forMethod(UpdateMethodEnum::Coolify);

        if ($coolify !== null) {
            return new CoolifyVariables(
                url: $coolify->setting('url'),
                application: $coolify->setting('application'),
                token: $coolify->token(),
                name: $coolify->setting('name'),
            );
        }

        $railway = FindUpdateConnection::forMethod(UpdateMethodEnum::Railway);
        $serviceId = config('app.railway_service_id');

        if ($railway !== null && is_string($serviceId) && $serviceId !== '') {
            return new RailwayVariables(
                token: $railway->token(),
                serviceId: $serviceId,
                name: $railway->setting('project'),
            );
        }

        return null;
    }

    /**
     * Which host the page can offer to connect when the variables are
     * nowhere it can reach: Railway when running on it, Coolify otherwise.
     *
     * @return 'railway'|'coolify'
     */
    public static function connectable(): string
    {
        $serviceId = config('app.railway_service_id');

        return is_string($serviceId) && $serviceId !== '' ? 'railway' : 'coolify';
    }
}
