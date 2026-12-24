<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\EmailBroadcastRecipient\Actions\FindEmailBroadcastRecipient;
use App\EmailBroadcastRecipient\Actions\MarkEmailBroadcastRecipient;
use App\EmailScore\Actions\AddEmailScore;
use App\EmailSequenceMember\Actions\FindEmailSequenceMember;
use App\EmailSequenceSend\Actions\FindEmailSequenceSend;
use App\EmailSequenceSend\Actions\MarkEmailSequenceSend;

/**
 * How a marketing email, of a broadcast or of a sequence, tells that it
 * was opened or a link in it followed. Opening loads a picture too small to see; a link goes by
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

    /**
     * Keeps that the email with this token was opened: one of a
     * broadcast's, or one of a sequence's. The first opening of an email
     * earns its address points.
     *
     * @return bool whether any email has the token
     */
    public static function opened(string $token): bool
    {
        $recipient = FindEmailBroadcastRecipient::byToken($token);

        if ($recipient->isNotNull()) {
            AddEmailScore::forEngagement(
                $recipient->getTeamId()->toNullableString(),
                $recipient->getEmail()->toNullableString(),
                opened: MarkEmailBroadcastRecipient::opened($recipient),
                clicked: false,
            );

            return true;
        }

        $send = FindEmailSequenceSend::byToken($token);

        if ($send->isNotNull()) {
            AddEmailScore::forEngagement(
                $send->getTeamId()->toNullableString(),
                FindEmailSequenceMember::emailById($send->getMemberId()->toNullableString()),
                opened: MarkEmailSequenceSend::opened($send),
                clicked: false,
            );

            return true;
        }

        return false;
    }

    /**
     * Keeps that a link in the email with this token was followed. The
     * first link followed in an email earns its address points.
     *
     * @return bool whether any email has the token
     */
    public static function clicked(string $token): bool
    {
        $recipient = FindEmailBroadcastRecipient::byToken($token);

        if ($recipient->isNotNull()) {
            AddEmailScore::forEngagement($recipient->getTeamId()->toNullableString(), $recipient->getEmail()->toNullableString(), ...MarkEmailBroadcastRecipient::clicked($recipient));

            return true;
        }

        $send = FindEmailSequenceSend::byToken($token);

        if ($send->isNotNull()) {
            AddEmailScore::forEngagement($send->getTeamId()->toNullableString(), FindEmailSequenceMember::emailById($send->getMemberId()->toNullableString()), ...MarkEmailSequenceSend::clicked($send));

            return true;
        }

        return false;
    }

    private static function signature(string $token, string $url): string
    {
        return substr(hash_hmac('sha256', $token.'|'.$url, config()->string('app.key')), 0, 32);
    }
}
