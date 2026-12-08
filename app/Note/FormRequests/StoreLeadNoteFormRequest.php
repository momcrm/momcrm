<?php

declare(strict_types=1);

namespace App\Note\FormRequests;

use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use App\Note\Actions\CreateNote;
use App\Note\Note;
use App\Note\NoteValidationRules;
use App\Shared\MorphMapKeyEnum;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Adds a note to a lead, from its page. Anyone who may change the lead may.
 */
final class StoreLeadNoteFormRequest extends FormRequest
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
        return NoteValidationRules::fields($this);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return NoteValidationRules::messages();
    }

    public function process(): RedirectResponse
    {
        CreateNote::fromNote(
            Note::new()
                ->setPropertyIfExists(Types::stringKeyed(Arr::only($this->validated(), NoteValidationRules::FIELDS)))
                ->setTeamId($this->lead->getTeamId()->toString())
                ->setSubjectType(MorphMapKeyEnum::Lead->value)
                ->setSubjectId($this->lead->getId()->toString())
                ->setUserId($this->user()?->id),
        );

        return back();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(NoteValidationRules::prepare($this));
    }
}
