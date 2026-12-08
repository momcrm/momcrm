<?php

declare(strict_types=1);

namespace App\LeadForm;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, LeadForm>
 */
final class LeadFormCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return LeadForm::class;
    }
}
