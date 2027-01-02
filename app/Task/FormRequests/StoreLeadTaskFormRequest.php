<?php

declare(strict_types=1);

namespace App\Task\FormRequests;

use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use App\Shared\MorphMapKeyEnum;
use App\Shared\Types;
use App\Task\Actions\CreateTask;
use App\Task\Task;
use App\Task\TaskValidationRules;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Adds a task to a lead, from its page. Anyone who may change the lead may.
 */
final class StoreLeadTaskFormRequest extends FormRequest
{
    public Lead $lead;

    public function __construct()
    {
        parent::__construct();

        $this->lead = Lead::new();
    }

    /**
     * @throws CouldNotFindLead
     */
    public function authorize(): Response
    {
        $this->lead = FindLead::byIdForTeam((string) $this->route('lead'), $this->user()?->current_team_id);

        if ($this->lead->isNull()) {
            throw CouldNotFindLead::notFound();
        }

        return Gate::authorize('update', $this->lead);
    }

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public function rules(): array
    {
        return TaskValidationRules::fields($this, (string) $this->user()?->current_team_id);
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
        $task = $this->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task added: :title', ['title' => $task->getTitle()->toString()])]);

        return back();
    }

    /**
     * Saves it without answering the browser, which is all an AI app needs.
     */
    public function save(): Task
    {
        return CreateTask::fromTask(
            Task::new()
                ->setPropertyIfExists(Types::stringKeyed(Arr::only($this->validated(), TaskValidationRules::FIELDS)))
                ->setTeamId($this->lead->getTeamId()->toString())
                ->setSubjectType(MorphMapKeyEnum::Lead->value)
                ->setSubjectId($this->lead->getId()->toString())
                ->setCreatedById($this->user()?->id),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(TaskValidationRules::prepare($this));
    }
}
