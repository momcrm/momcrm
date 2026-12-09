<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * A cell of an exported CSV file holding text a person typed.
 */
final class CsvCell
{
    /**
     * The text, kept from being read as a formula by spreadsheets: a cell
     * that starts like one gets a leading apostrophe, which they show as text.
     */
    public static function text(?string $text): string
    {
        $text ??= '';

        return in_array(mb_substr($text, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$text : $text;
    }
}
