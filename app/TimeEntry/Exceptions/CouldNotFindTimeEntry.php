<?php

declare(strict_types=1);

namespace App\TimeEntry\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindTimeEntry extends NotFoundHttpException
{
    /**
     * A 404 rather than a 403, so another team's time is not revealed.
     */
    public static function notFound(): self
    {
        return new self('Time entry not found.');
    }
}
