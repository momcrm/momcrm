<?php

declare(strict_types=1);

namespace App\Note\Actions;

use App\Note\Note;
use App\Note\NoteEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

final readonly class DeleteNote
{
    public function __construct(
        private Note $note,
    ) {}

    public function __invoke(): void
    {
        NoteEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->note->getId()->toString())
            ?->delete();
    }

    public static function fromNote(Note $note): void
    {
        new self($note)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
