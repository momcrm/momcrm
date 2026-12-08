<?php

declare(strict_types=1);

namespace App\Task\FormRequests;

use App\Shared\Types;
use App\Task\Actions\FindTask;
use App\Task\Actions\UpdateTask;
use App\Task\Exceptions\CouldNotFindTask;
use App\Task\Task;
use App\Task\TaskValidationRules;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Changes a task, from its dialog or by ticking it done. Anyone who may
 * change its lead or deal may.
 */
final class PatchTaskFormRequest extends FormRequest
{
    public Task $task;

    public function __construct()
    {
        parent::__construct();

        $this->task = Task::new();
    }

    /**
     * @throws CouldNotFindTask
     */
    public function authorize(): Response
    {
        $this->task = FindTask::byIdForTeam((string) $this->route('task'), $this->user()?->current_team_id);
        $subject = FindTask::subjectOf($this->task);

        if ($this->task->isNull() || $subject->isNull()) {
            throw CouldNotFindTask::notFound();
        }

        return Gate::authorize('update', $subject);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        return TaskValidationRules::fields($this, (string) $this->user()?->current_team_id, isChange: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return TaskValidationRules::messages();
    }

    public function process(): RedirectResponse
    {
        UpdateTask::fromTask(
            $this->task->setPropertyIfExists(Types::stringKeyed(Arr::only($this->validated(), TaskValidationRules::FIELDS))),
            (string) $this->user()?->id,
        );

        return back();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(TaskValidationRules::prepare($this, isChange: true));
    }
}
