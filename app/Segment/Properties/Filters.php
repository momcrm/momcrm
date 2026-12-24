<?php

declare(strict_types=1);

namespace App\Segment\Properties;

use App\Shared\Types;
use Mom\Data\AbstractCollection;

/**
 * The filters that pick the segment's people, as its list takes them from a
 * query string, such as `status` and `cf[<field id>]`. None means everyone
 * the list shows with no filters.
 */
final class Filters extends AbstractCollection
{
    public static function getName(): string
    {
        return 'filters';
    }

    /**
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        return Types::stringKeyed($this->toNullableArray() ?? []);
    }
}
