<?php

declare(strict_types=1);

namespace App\Segment\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindSegment extends NotFoundHttpException
{
    /**
     * A 404 rather than a 403, so another team's segments are not revealed.
     */
    public static function notFound(): self
    {
        return new self('Segment not found.');
    }
}
