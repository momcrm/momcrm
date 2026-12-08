<?php

declare(strict_types=1);

namespace App\Note;

use App\Shared\Traits\Enum;

enum NoteRelationship: string
{
    use Enum;

    case Author = 'author';
    case Subject = 'subject';
}
