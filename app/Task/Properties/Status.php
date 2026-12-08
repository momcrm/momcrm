<?php

declare(strict_types=1);

namespace App\Task\Properties;

use App\Task\TaskStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Mom\Data\AbstractEnum;

/**
 * Where the task stands: open (backlog, to do, in progress) or closed (done, canceled).
 */
final class Status extends AbstractEnum
{
    public static function getName(): string
    {
        return 'status';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', Rule::enum(TaskStatusEnum::class)];
    }

    public static function forEloquentFactoryValue(): string
    {
        return TaskStatusEnum::Todo->value;
    }

    public function toNullableEnum(): ?TaskStatusEnum
    {
        $value = $this->toValue();

        if ($value instanceof TaskStatusEnum) {
            return $value;
        }

        return is_string($value) ? TaskStatusEnum::tryFrom($value) : null;
    }

    public function toEnum(): TaskStatusEnum
    {
        return $this->toNullableEnum() ?? TaskStatusEnum::Todo;
    }
}
