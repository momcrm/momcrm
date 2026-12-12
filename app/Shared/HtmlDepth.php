<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Whether HTML has elements inside elements further down than anything a
 * person or a mail program writes.
 *
 * The HTML cleaners go into each element with a function that calls itself,
 * and PHP stops with a crash some thousands of elements down, taking the
 * request or the job with it. An email of a hundred kilobytes is enough, and
 * anyone can send one to a mailbox, so HTML is measured before it is cleaned
 * and shown as plain text when it is too deep.
 *
 * The tags are counted as they come, without building the document: a parser
 * takes minutes over HTML that deep.
 */
final class HtmlDepth
{
    /**
     * A newsletter of tables in tables goes a few dozen elements down.
     */
    public const int LIMIT = 250;

    /**
     * Elements that are never left open inside themselves: those with no
     * content, and those a browser closes when the next one starts, such as
     * a paragraph or a table cell. They go deeper only between other
     * elements, which are counted.
     *
     * @var list<string>
     */
    private const array NEVER_NESTED = [
        'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr',
        'html', 'head', 'body', 'p', 'li', 'dt', 'dd', 'option', 'a', 'tr', 'td', 'th', 'thead', 'tbody', 'tfoot',
    ];

    public static function isTooDeep(string $html, int $limit = self::LIMIT): bool
    {
        // Every element starts with "<", so fewer of them cannot go that deep.
        if (substr_count($html, '<') <= $limit) {
            return false;
        }

        $depth = 0;
        $offset = 0;

        while (preg_match('#<(/?)([a-z][a-z0-9]*)#i', $html, $tag, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $offset = $tag[0][1] + strlen($tag[0][0]);

            if (in_array(strtolower($tag[2][0]), self::NEVER_NESTED, true)) {
                continue;
            }

            $depth = $tag[1][0] === '/' ? max(0, $depth - 1) : $depth + 1;

            if ($depth > $limit) {
                return true;
            }
        }

        return false;
    }
}
