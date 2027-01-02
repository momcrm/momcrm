<?php

declare(strict_types=1);

namespace App\AiConnection\Controllers;

use App\AiConnection\FormRequests\ConnectAiAppFormRequest;
use Symfony\Component\HttpFoundation\Response;

final class ConnectAiAppController
{
    public function __invoke(ConnectAiAppFormRequest $request): Response
    {
        return $request->process();
    }
}
