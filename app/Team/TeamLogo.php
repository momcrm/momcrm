<?php

declare(strict_types=1);

namespace App\Team;

use App\Attachment\Actions\CreateAttachment;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * What a team's logo can be, and where its file is kept. It is shown in the
 * emails and PDFs the team sends and in its customer portal, so only the picture types every mail program shows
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
     * How many pixels high the logo is in a PDF's file. It is shown a
     * quarter of that, so it is still sharp in print.
     */
    private const int PDF_HEIGHT = 176;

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

    /**
     * A team's logo as an address that holds the picture itself, for a PDF,
     * which fetches nothing. Null for a team without one, or whose file is
     * gone or cannot be opened: an invoice goes out without its logo rather
     * than not at all.
     *
     * It is made as small as a PDF needs and put on white, as the page is.
     * The PDF library goes through a see-through picture pixel by pixel,
     * which takes far too long for a large one.
     */
    public static function forPdf(Team $team): ?string
    {
        $path = $team->getLogoPath()->toNullableString();
        $contents = $path === null ? null : Storage::disk(CreateAttachment::disk())->get($path);
        $picture = $contents === null || ! self::fitsInMemory($contents) ? false : @imagecreatefromstring($contents);

        if ($picture === false) {
            return null;
        }

        $height = min(self::PDF_HEIGHT, imagesy($picture));
        $width = max(1, (int) round(imagesx($picture) * $height / imagesy($picture)));
        $page = imagecreatetruecolor($width, $height);

        imagefill($page, 0, 0, (int) imagecolorallocate($page, 255, 255, 255));
        imagecopyresampled($page, $picture, 0, 0, 0, 0, $width, $height, imagesx($picture), imagesy($picture));

        ob_start();
        imagepng($page);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    /**
     * Whether there is memory to open a picture, which takes up to eight
     * bytes a pixel however small its file is. Running out cannot be caught,
     * and would stop the invoice the logo is for. PHP's limit is on the
     * memory it has set aside, not only on what is in use.
     */
    private static function fitsInMemory(string $contents): bool
    {
        $size = @getimagesizefromstring($contents);
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $size !== false && ($limit <= 0 || $limit - memory_get_usage(true) > $size[0] * $size[1] * 8);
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
