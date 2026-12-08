<?php

declare(strict_types=1);

namespace App\Note\Actions;

use App\Article\ArticleBody;
use App\Note\Note;
use App\Note\NoteEloquentModel;
use App\Note\Properties\Id;

/**
 * Adds a note to a lead or a deal, its body cut down to what the editor
 * makes.
 */
final readonly class CreateNote
{
    public function __construct(
        private Note $note,
    ) {}

    public function __invoke(): Note
    {
        if ($this->note->getId()->isNull()) {
            $this->note->setId(Id::generate());
        }

        $this->note->setBody(ArticleBody::sanitise($this->note->getBody()->toNullableString()));

        $model = NoteEloquentModel::query()->create($this->note->forDatabaseCreate());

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
