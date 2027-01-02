<?php

declare(strict_types=1);

namespace App\AiConnection\Controllers;

use App\AiConnection\Actions\DisconnectAiApp;
use App\AiConnection\Actions\FindAiConnection;
use App\AiConnection\Exceptions\CouldNotFindAiConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

final class DisconnectAiAppController
{
    /**
     * @throws CouldNotFindAiConnection
     */
    public function __invoke(Request $request, string $connection): RedirectResponse
    {
        $aiConnection = FindAiConnection::byIdForUser($connection, (string) $request->user()?->id);

        if ($aiConnection->isNull()) {
            throw CouldNotFindAiConnection::notFound();
        }

        DisconnectAiApp::fromAiConnection($aiConnection);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is disconnected.', ['name' => $aiConnection->getName()->toString()])]);

        return to_route('ai-connections.index');
    }
}
