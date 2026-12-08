<?php

declare(strict_types=1);

namespace App\Task\FormRequests;

use App\Task\Actions\DeleteTask;
use App\Task\Actions\FindTask;
use App\Task\Exceptions\CouldNotFindTask;
use App\Task\Task;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Deletes a task. Anyone who may change its lead or deal may.
 */
final class DeleteTaskFormRequest extends FormRequest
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
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function process(): RedirectResponse
    {
        DeleteTask::fromTask($this->task);

        return back();
    }
}
