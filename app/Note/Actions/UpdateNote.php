<?php

declare(strict_types=1);

namespace App\Note\Actions;

use App\Article\ArticleBody;
use App\Note\Note;
use App\Note\NoteEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

/**
 * Saves a change to a note, its body cut down to what the editor makes.
 */
final readonly class UpdateNote
{
    public function __construct(
        private Note $note,
    ) {}

    public function __invoke(): Note
    {
        $model = NoteEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->note->getId()->toString());

        if ($model === null) {
            return $this->note;
        }

        $this->note->setBody(ArticleBody::sanitise($this->note->getBody()->toNullableString()));

        $model->update($this->note->forDatabaseUpdate());

        return Note::fromEloquentModel($model->refresh());
    }

    public static function fromNote(Note $note): Note
    {
        return new self($note)->handle();
    }

    public function handle(): Note
    {
        return $this->__invoke();
    }

    public function execute(): Note
    {
        return $this->__invoke();
    }
}
