<?php

declare(strict_types=1);

namespace App\TimeEntry\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractBoolean;

/**
 * Whether the time is charged to the ticket's company. Time that isn't is
 * still counted, such as work covered by an agreement.
 */
final class Billable extends AbstractBoolean
{
    public static function getName(): string
    {
        return 'billable';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['boolean'];
    }

    public function default(): bool
    {
        return false;
    }
}
