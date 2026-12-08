<?php

declare(strict_types=1);

namespace App\Note\FormRequests;

use App\Note\Actions\FindNote;
use App\Note\Actions\UpdateNote;
use App\Note\Exceptions\CouldNotFindNote;
use App\Note\Note;
use App\Note\NoteValidationRules;
use App\Shared\Types;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Changes a note's title and body. Anyone who may change its lead or deal
 * may.
 */
final class PatchNoteFormRequest extends FormRequest
{
    public Note $note;

    public function __construct()
    {
        parent::__construct();

        $this->note = Note::new();
    }

    /**
     * @throws CouldNotFindNote
     */
    public function authorize(): Response
    {
        $this->note = FindNote::byIdForTeam((string) $this->route('note'), $this->user()?->current_team_id);
        $subject = FindNote::subjectOf($this->note);

        if ($this->note->isNull() || $subject->isNull()) {
            throw CouldNotFindNote::notFound();
        }

        return Gate::authorize('update', $subject);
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
        UpdateNote::fromNote(
            $this->note->setPropertyIfExists(Types::stringKeyed(Arr::only($this->validated(), NoteValidationRules::FIELDS))),
        );

        return back();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(NoteValidationRules::prepare($this));
    }
}
