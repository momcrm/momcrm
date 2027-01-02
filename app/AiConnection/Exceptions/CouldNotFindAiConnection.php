<?php

declare(strict_types=1);

namespace App\AiConnection\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindAiConnection extends NotFoundHttpException
{
    /**
     * A 404 rather than a 403, so nobody learns what others connected.
     */
    public static function notFound(): self
    {
        return new self('AI app not found.');
    }
}
