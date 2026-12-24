<?php

declare(strict_types=1);

namespace App\EmailSequence\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindEmailSequence extends NotFoundHttpException
{
    /**
     * A 404 rather than a 403, so another team's sequences are not revealed.
     */
    public static function notFound(): self
    {
        return new self('Sequence not found.');
    }
}
