<?php

declare(strict_types=1);

namespace App\MailboxMessage;

/**
 * An HTML email as plain text, for mail that has no plain-text part. Only the
 * words and their line breaks are kept.
 */
final class HtmlToText
{
    public static function convert(string $html): string
    {
        $text = self::withoutHidden($html);

        // Source line breaks mean nothing in HTML; the tags decide.
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;
        $text = preg_replace('#<br\s*/?>#i', "\n", $text) ?? $text;
        $text = preg_replace('#<li\b[^>]*>#i', "\n- ", $text) ?? $text;
        $text = preg_replace('#</(p|div|tr|table|ul|ol|blockquote|h[1-6])\s*>#i', "\n\n", $text) ?? $text;
        $text = preg_replace('#</(td|th)\s*>#i', ' ', $text) ?? $text;

        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        $lines = array_map(fn (string $line): string => mb_trim($line), explode("\n", $text));
        $text = preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)) ?? '';

        return mb_trim($text);
    }

    /**
     * The HTML without what a reader never sees: the head, styles, scripts,
     * titles and comments. One that never closes hides the rest, as it does
     * in a browser.
     *
     * The HTML is read once from start to end. Looking for each closing tag
     * with a pattern over the whole email took minutes on a large email made
     * of tags that never close, which anyone can send to a mailbox.
     */
    private static function withoutHidden(string $html): string
    {
        $visible = '';
        $offset = 0;

        while (preg_match('#<!--|<(head|style|script|title)\b#i', $html, $found, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $start = $found[0][1];
            $visible .= substr($html, $offset, $start - $offset);
            $name = $found[1][0] ?? null;

            if ($name === null) {
                $end = strpos($html, '-->', $start + 4);
                $after = $end === false ? false : $end + 3;
            } else {
                $after = self::afterClosingTag($html, $name, $start);
            }

            if ($after === false) {
                return $visible;
            }

            $offset = $after;
        }

        return $visible.substr($html, $offset);
    }

    /**
     * Where the text goes on after the element that opens at the given place,
     * or false when it never closes.
     */
    private static function afterClosingTag(string $html, string $name, int $start): int|false
    {
        $opened = strpos($html, '>', $start);

        if ($opened === false || preg_match('#</'.preg_quote($name, '#').'\b#i', $html, $closing, PREG_OFFSET_CAPTURE, $opened) !== 1) {
            return false;
        }

        $closed = strpos($html, '>', $closing[0][1]);

        return $closed === false ? false : $closed + 1;
    }
}
