<?php

declare(strict_types=1);

namespace App\Task;

use App\Shared\Table;
use App\Shared\Types;
use App\Task\Properties\AssigneeId;
use App\Task\Properties\Description;
use App\Task\Properties\DueOn;
use App\Task\Properties\Priority;
use App\Task\Properties\Status;
use App\Task\Properties\Title;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The rules a task's fields follow, shared by adding one to a lead or a
 * deal and by changing one.
 */
final class TaskValidationRules
{
    /** The task's own fields, as the dialog sends them. */
    public const array FIELDS = ['title', 'description', 'status', 'priority', 'due_on', 'assignee_id'];

    /**
     * Each field's rules. A change may leave fields out, as ticking a task
     * done sends only its status.
     *
     * @return array<string, array<array-key, mixed>>
     */
    public static function fields(FormRequest $request, string $teamId, bool $isChange = false): array
    {
        $rules = [
            Title::getNameForValidation() => Title::getValidationRulesForCreate($request),
            Description::getNameForValidation() => Description::getValidationRulesForCreate($request),
            Status::getNameForValidation() => Status::getValidationRulesForCreate($request),
            Priority::getNameForValidation() => Priority::getValidationRulesForCreate($request),
            DueOn::getNameForValidation() => DueOn::getValidationRulesForCreate($request),
            AssigneeId::getNameForValidation() => [
                ...AssigneeId::getValidationRulesForCreate($request),
                Rule::exists(Table::TeamUser->value, 'user_id')->where('team_id', $teamId),
            ],
        ];

        return $isChange
            ? array_map(fn (array $fieldRules): array => ['sometimes', ...$fieldRules], $rules)
            : $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            Title::getNameForValidation().'.required' => __('Say what is to be done.'),
            AssigneeId::getNameForValidation().'.exists' => __('Choose someone in your team.'),
        ];
    }

    /**
     * What was sent, with blank text as nothing; a new task with no status
     * or priority is to do, at medium priority.
     *
     * @return array<string, mixed>
     */
    public static function prepare(FormRequest $request, bool $isChange = false): array
    {
        $sent = Types::stringKeyed(array_map(
            fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : $value,
            $request->only(self::FIELDS),
        ));

        if (! $isChange) {
            $sent[Status::getNameForValidation()] ??= TaskStatusEnum::Todo->value;
            $sent[Priority::getNameForValidation()] ??= TaskPriorityEnum::Medium->value;
        }

        return $sent;
    }
}
