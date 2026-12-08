<?php

declare(strict_types=1);

namespace App\Task\Properties;

use App\Task\TaskPriorityEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Mom\Data\AbstractEnum;

/**
 * How much the task matters next to the others.
 */
final class Priority extends AbstractEnum
{
    public static function getName(): string
    {
        return 'priority';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', Rule::enum(TaskPriorityEnum::class)];
    }

    public static function forEloquentFactoryValue(): string
    {
        return TaskPriorityEnum::Medium->value;
    }

    public function toNullableEnum(): ?TaskPriorityEnum
    {
        $value = $this->toValue();

        if ($value instanceof TaskPriorityEnum) {
            return $value;
        }

        return is_string($value) ? TaskPriorityEnum::tryFrom($value) : null;
    }

    public function toEnum(): TaskPriorityEnum
    {
        return $this->toNullableEnum() ?? TaskPriorityEnum::Medium;
    }
}
