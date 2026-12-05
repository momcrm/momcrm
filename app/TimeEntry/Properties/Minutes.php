<?php

declare(strict_types=1);

namespace App\TimeEntry\Properties;

use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractInteger;

/**
 * How long the work took, in whole minutes: at most a day.
 */
final class Minutes extends AbstractInteger
{
    public static function getName(): string
    {
        return 'minutes';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'integer', 'min:1', 'max:1440'];
    }

    /**
     * The time as people say it, such as "1h 15m", "2h" or "45m".
     */
    public static function format(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return match (true) {
            $hours === 0 => "{$rest}m",
            $rest === 0 => "{$hours}h",
            default => "{$hours}h {$rest}m",
        };
    }
}
