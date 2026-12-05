<?php

declare(strict_types=1);

namespace App\SlaPolicy\Properties;

use Mom\Data\AbstractCollection;

/**
 * How soon tickets of each priority must be answered and resolved, in
 * minutes of the policy's hours, keyed by the priority's id:
 * {"<priority id>": {"response": 60, "resolution": 240}}. A target left out,
 * or null, isn't timed.
 */
final class Targets extends AbstractCollection
{
    public static function getName(): string
    {
        return 'targets';
    }

    /**
     * The targets for one priority.
     *
     * @return array{response: ?int, resolution: ?int}
     */
    public function forPriority(?string $priorityId): array
    {
        $target = $priorityId === null ? null : $this->toCollection()->get($priorityId);

        return [
            'response' => is_array($target) && is_int($target['response'] ?? null) ? $target['response'] : null,
            'resolution' => is_array($target) && is_int($target['resolution'] ?? null) ? $target['resolution'] : null,
        ];
    }
}
