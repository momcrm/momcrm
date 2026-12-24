<?php

declare(strict_types=1);

namespace App\Segment\Properties;

use App\Segment\SegmentTargetEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Mom\Data\AbstractEnum;

/**
 * Whether the segment is of leads or of contacts. It never changes: the
 * filters of one list mean nothing to the other.
 */
final class Target extends AbstractEnum
{
    public static bool $includeInDatabaseUpdate = false;

    public static function getName(): string
    {
        return 'target';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', Rule::enum(SegmentTargetEnum::class)];
    }

    public static function forEloquentFactoryValue(): string
    {
        return SegmentTargetEnum::Lead->value;
    }

    public function toNullableEnum(): ?SegmentTargetEnum
    {
        $value = $this->toValue();

        if ($value instanceof SegmentTargetEnum) {
            return $value;
        }

        return is_string($value) ? SegmentTargetEnum::tryFrom($value) : null;
    }

    public function toEnum(): SegmentTargetEnum
    {
        return $this->toNullableEnum() ?? SegmentTargetEnum::Lead;
    }
}
