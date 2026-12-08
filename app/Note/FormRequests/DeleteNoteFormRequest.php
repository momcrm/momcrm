<?php

declare(strict_types=1);

namespace App\Note\FormRequests;

use App\Note\Actions\DeleteNote;
use App\Note\Actions\FindNote;
use App\Note\Exceptions\CouldNotFindNote;
use App\Note\Note;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Deletes a note. Anyone who may change its lead or deal may.
 */
final class DeleteNoteFormRequest extends FormRequest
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
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function process(): RedirectResponse
    {
        DeleteNote::fromNote($this->note);

        return back();
    }
}
