<?php

declare(strict_types=1);

namespace App\Note;

use App\Article\ArticleBody;
use App\Note\Properties\Body;
use App\Note\Properties\Title;
use App\Shared\Types;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The rules a note's fields follow, shared by adding one to a lead or a
 * deal and by changing one.
 */
final class NoteValidationRules
{
    /** The note's own fields, as the dialog sends them. */
    public const array FIELDS = ['title', 'body'];

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public static function fields(FormRequest $request): array
    {
        return [
            Title::getNameForValidation() => Title::getValidationRulesForCreate($request),
            Body::getNameForValidation() => Body::getValidationRulesForCreate($request),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            Body::getNameForValidation().'.required' => __('Write the note.'),
        ];
    }

    /**
     * What was sent, with a blank title as none and the body cut down to
     * what the editor makes, so a body with nothing left in it is missing.
     *
     * @return array<string, mixed>
     */
    public static function prepare(FormRequest $request): array
    {
        $title = $request->input(Title::getNameForValidation());
        $body = $request->input(Body::getNameForValidation());

        return Types::stringKeyed([
            Title::getNameForValidation() => is_string($title) && trim($title) !== '' ? trim($title) : null,
            Body::getNameForValidation() => is_string($body) ? (ArticleBody::sanitise($body) ?: null) : $body,
        ]);
    }
}
