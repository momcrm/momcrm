<?php

declare(strict_types=1);

namespace App\Note\Properties;

use App\Article\Properties\Body as ArticleBodyProperty;
use Illuminate\Foundation\Http\FormRequest;
use Mom\Data\AbstractString;

/**
 * The note itself, as HTML from the editor. It is only ever stored after
 * ArticleBody::sanitise(), so it can be shown as it is.
 */
final class Body extends AbstractString
{
    public static function getName(): string
    {
        return 'body';
    }

    /**
     * @return array<int, mixed>
     */
    public static function getValidationRulesForCreate(FormRequest $request): array
    {
        return ['required', 'string', 'max:'.ArticleBodyProperty::MAX_LENGTH];
    }
}
