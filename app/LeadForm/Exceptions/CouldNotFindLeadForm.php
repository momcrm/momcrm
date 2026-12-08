<?php

declare(strict_types=1);

namespace App\LeadForm\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CouldNotFindLeadForm extends NotFoundHttpException
{
    public static function notFound(): self
    {
        return new self(__('This form is not taking enquiries.'));
    }
}
