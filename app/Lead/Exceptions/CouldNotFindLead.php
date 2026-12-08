<?php

declare(strict_types=1);

namespace App\Lead\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindLead extends NotFoundHttpException
{
    /**
     * A 404 rather than a 403, so another team's leads are not revealed.
     */
    public static function notFound(): self
    {
        return new self('Lead not found.');
    }
}
