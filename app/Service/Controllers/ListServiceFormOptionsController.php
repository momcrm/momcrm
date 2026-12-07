<?php

declare(strict_types=1);

namespace App\Service\Controllers;

use App\Service\Actions\FindService;
use App\Service\Exceptions\CouldNotFindService;
use App\Service\ServiceFormOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * What a cell of the services table offers when it changes a service's rate
 * or location: the rates priced in its company's currency (and its own) and
 * its company's locations, as the service's settings form offers them.
 */
final class ListServiceFormOptionsController
{
    /**
     * @throws CouldNotFindService
     */
    public function __invoke(Request $request, string $service): JsonResponse
    {
        $teamId = (string) $request->user()?->current_team_id;
        $found = FindService::byIdForTeam($service, $teamId);

        if ($found->isNull()) {
            throw CouldNotFindService::notFound();
        }

        Gate::authorize('update', $found);

        return response()->json(ServiceFormOptions::for($found->getCustomerId()->toString(), $teamId, $found));
    }
}
