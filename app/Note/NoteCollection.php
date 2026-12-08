<?php

declare(strict_types=1);

namespace App\Note;

use App\Shared\Abstracts\AbstractDataCollection;

/**
 * @extends AbstractDataCollection<int, Note>
 */
final class NoteCollection extends AbstractDataCollection
{
    public static function dataClass(): string
    {
        return Note::class;
    }

    /**
     * Each note as the lead and deal pages list it, in order.
     *
     * @return list<array{id: string, title: ?string, body: string, user_id: ?string, created_at: ?string, updated_at: ?string}>
     */
    public function toListItems(): array
    {
        return array_values($this->map(fn (Note $note): array => $note->toListItem())->all());
    }
}
