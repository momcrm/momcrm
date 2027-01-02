<?php

declare(strict_types=1);

namespace App\Task\FormRequests;

use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\Exceptions\CouldNotFindDeal;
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
 * Adds a task to a deal, from its page. Anyone who may change the deal may.
 */
final class StoreDealTaskFormRequest extends FormRequest
{
    public Deal $deal;

    public function __construct()
    {
        parent::__construct();

        $this->deal = Deal::new();
    }

    /**
     * @throws CouldNotFindDeal
     */
    public function authorize(): Response
    {
        $this->deal = FindDeal::byIdForTeam((string) $this->route('deal'), $this->user()?->current_team_id);

        if ($this->deal->isNull()) {
            throw CouldNotFindDeal::notFound();
        }

        return Gate::authorize('update', $this->deal);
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
                ->setTeamId($this->deal->getTeamId()->toString())
                ->setSubjectType(MorphMapKeyEnum::Deal->value)
                ->setSubjectId($this->deal->getId()->toString())
                ->setCreatedById($this->user()?->id),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge(TaskValidationRules::prepare($this));
    }
}
