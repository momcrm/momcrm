<?php

declare(strict_types=1);

namespace App\EmailPreference\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindEmailPreference extends NotFoundHttpException
{
    public static function notFound(): self
    {
        return new self(__('This link is no longer valid.'));
    }
}
