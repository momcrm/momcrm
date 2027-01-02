<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\User\UserEloquentModel;
use Illuminate\Auth\AuthenticationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

abstract class AbstractTool extends Tool
{
    /**
     * Who the app is working for. Their current team is the one the app was
     * connected to.
     *
     * @throws AuthenticationException
     */
    final protected function person(Request $request): UserEloquentModel
    {
        $user = $request->user();

        return $user instanceof UserEloquentModel ? $user : throw new AuthenticationException(guards: ['api']);
    }
}
