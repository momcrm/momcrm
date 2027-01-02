<?php

declare(strict_types=1);

namespace App\AiConnection\Controllers;

use Illuminate\Http\Request;
use Laravel\Passport\Contracts\AuthorizationViewResponse;
use Laravel\Passport\Http\Controllers\AuthorizationController;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where an AI app sends someone to be let in. Passport checks what the app
 * asks for, then ConnectAiAppPage asks the person.
 */
final class ShowConnectAiAppController
{
    public function __invoke(
        ServerRequestInterface $psrRequest,
        Request $request,
        ResponseInterface $psrResponse,
        AuthorizationViewResponse $view,
    ): Response|AuthorizationViewResponse {
        // Always ask. Passport would let an app that was let in before
        // straight back in, without a choice of team, and an app whose team
        // has since turned AI apps off would go round in circles.
        $request->merge(['prompt' => 'consent']);

        return resolve(AuthorizationController::class)->authorize($psrRequest, $request, $psrResponse, $view);
    }
}
