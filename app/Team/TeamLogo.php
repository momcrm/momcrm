<?php

declare(strict_types=1);

namespace App\Team;

use App\Attachment\Actions\CreateAttachment;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * What a team's logo can be, and where its file is kept. It is shown in the
 * emails the team sends, so only the picture types every mail program shows
 * are taken: Gmail and Outlook leave SVG out.
 */
final class TeamLogo
{
    public const string FIELD = 'logo';

    /**
     * The type each file is served as, by its extension.
     */
    public const array MIME_TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg'];

    /**
     * How many times wider than high a logo can be: it is shown 28 pixels
     * high beside the team's name.
     */
    private const int MAX_RATIO = 5;

    /**
     * @return array<string, array<int, string|Closure>>
     */
    public static function rules(): array
    {
        return [
            self::FIELD => ['bail', 'required', 'file', 'mimes:jpg,png', 'max:1024', 'dimensions:min_width=56,min_height=56,max_width=4000,max_height=4000', self::hasFittingShape(...)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            self::FIELD.'.required' => __('Choose a picture to upload.'),
            self::FIELD.'.uploaded' => __('The logo can be up to 1 MB.'),
            self::FIELD.'.mimes' => __('Upload a PNG or JPG picture.'),
            self::FIELD.'.max' => __('The logo can be up to 1 MB.'),
            self::FIELD.'.dimensions' => __('The logo must be between 56 and 4000 pixels wide and high.'),
        ];
    }

    /**
     * The folder a team's logo is in, on the files disk.
     */
    public static function folder(string $teamId): string
    {
        return "team-logos/{$teamId}";
    }

    public static function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(CreateAttachment::disk())->delete($path);
        }
    }

    /**
     * @param  Closure(string): mixed  $fail
     */
    private static function hasFittingShape(string $attribute, mixed $value, Closure $fail): void
    {
        $size = $value instanceof UploadedFile ? getimagesize($value->getPathname()) : false;

        if ($size === false || $size[1] > $size[0] * 2 || $size[0] > $size[1] * self::MAX_RATIO) {
            $fail(__('Use a logo at most :ratio times as wide as it is high, and no more than twice as high as it is wide.', ['ratio' => self::MAX_RATIO]));
        }
    }
}
