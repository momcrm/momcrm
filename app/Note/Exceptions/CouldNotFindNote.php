<?php

declare(strict_types=1);

namespace App\Note\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindNote extends NotFoundHttpException
{
    /**
     * A 404 rather than a 403, so another team's notes are not revealed.
     */
    public static function notFound(): self
    {
        return new self('Note not found.');
    }
}
