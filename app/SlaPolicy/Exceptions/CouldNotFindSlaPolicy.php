<?php

declare(strict_types=1);

namespace App\SlaPolicy\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindSlaPolicy extends NotFoundHttpException
{
    /**
     * A 404 rather than a 403, so another team's policies are not revealed.
     */
    public static function notFound(): self
    {
        return new self('SLA policy not found.');
    }
}
