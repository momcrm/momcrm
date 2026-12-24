<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

/**
 * How a broadcast finds out that a recipient opened its email or followed
 * a link in it. Opening loads a picture too small to see; a link goes by
 * way of the app, which sends the reader on to where it pointed.
 *
 * A link's destination travels in the link, signed with the app's key, so
 * the app only ever sends a reader on to an address it put in an email
 * itself: nobody can use it to dress up a link to somewhere else.
 */
final class EmailBroadcastTracking
{
    public static function openUrl(string $token): string
    {
        return route('email-broadcasts.open', ['token' => $token]);
    }

    public static function clickUrl(string $token, string $url): string
    {
        return route('email-broadcasts.click', ['token' => $token, 'u' => $url, 's' => self::signature($token, $url)]);
    }

    public static function isSigned(string $token, string $url, string $signature): bool
    {
        return hash_equals(self::signature($token, $url), $signature);
    }

    /**
     * An email's HTML with its links going by way of the app and the
     * picture that tells of an opening at its end. Links to the addresses
     * given are left alone, as are those that are not web addresses.
     *
     * @param  list<string>  $untracked
     */
    public static function track(string $html, string $token, array $untracked = []): string
    {
        $html = (string) preg_replace_callback(
            '/(<a\b[^>]*?\bhref=")(https?:\/\/[^"]+)(")/i',
            function (array $match) use ($token, $untracked): string {
                $url = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5);

                return in_array($url, $untracked, true)
                    ? $match[0]
                    : $match[1].e(self::clickUrl($token, $url)).$match[3];
            },
            $html,
        );

        $picture = '<img src="'.e(self::openUrl($token)).'" width="1" height="1" alt="" style="border: 0;">';

        return str_contains($html, '</body>')
            ? str_replace('</body>', $picture.'</body>', $html)
            : $html.$picture;
    }

    private static function signature(string $token, string $url): string
    {
        return substr(hash_hmac('sha256', $token.'|'.$url, config()->string('app.key')), 0, 32);
    }
}
