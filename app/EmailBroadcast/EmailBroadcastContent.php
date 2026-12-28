<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\Inbox\InboxMail;
use App\Team\Team;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Str;

/**
 * Turns what a team wrote into the email one person gets. The body is
 * Markdown, set in the same frame as the app's other emails under the
 * team's name, and ends with why they are getting it and a link to stop.
 *
 * Merge fields are written {{first_name}}, {{last_name}}, {{name}},
 * {{company}} and {{email}}. One may carry what to say when the person has
 * no such detail: {{first_name|there}}.
 *
 * @phpstan-type Person array{email: string, first_name: ?string, last_name: ?string, company: ?string}
 */
final class EmailBroadcastContent
{
    /**
     * The merge fields a subject and a body may hold.
     */
    public const array MERGE_FIELDS = ['first_name', 'last_name', 'name', 'company', 'email'];

    /**
     * @param  Person  $person
     * @param  string  $preferencesUrl  where the person stops these emails
     * @param  ?string  $trackingToken  the recipient's token; without one, opening and links are not tracked
     */
    public static function for(EmailBroadcast $broadcast, Team $team, array $person, string $preferencesUrl, ?string $trackingToken = null): EmailBroadcastEmail
    {
        return self::of($broadcast->getSubject()->toString(), $broadcast->getBody()->toString(), $team, $person, $preferencesUrl, $trackingToken);
    }

    /**
     * The same for any subject and body, such as a step of a sequence.
     *
     * @param  Person  $person
     * @param  string  $preferencesUrl  where the person stops these emails
     * @param  ?string  $trackingToken  the email's token; without one, opening and links are not tracked
     */
    public static function of(string $subject, string $body, Team $team, array $person, string $preferencesUrl, ?string $trackingToken = null): EmailBroadcastEmail
    {
        $subject = self::merge($subject, $person, false);
        $body = self::merge($body, $person, true);
        $data = [
            'title' => $subject,
            'sender' => $team->getName()->toString(),
            'logoUrl' => $team->getLogoUrl(),
            'address' => $team->getBillingAddress()->toNullableString(),
            'body' => $body,
            'bodyHtml' => self::html($body),
            'preferencesUrl' => $preferencesUrl,
        ];
        $markdown = resolve(Markdown::class);
        $html = $markdown->render('broadcasts.email', $data)->toHtml();

        return new EmailBroadcastEmail(
            subject: $subject,
            html: $trackingToken === null ? $html : EmailBroadcastTracking::track($html, $trackingToken, [$preferencesUrl]),
            text: mb_trim($markdown->renderText('broadcasts.email-text', $data)->toHtml()),
        );
    }

    /**
     * The body as HTML. It is Markdown and nothing else: HTML written into
     * it is shown as the text it is, and a link can only lead to a web or
     * mail address, so a body cannot carry a script or a form into
     * anyone's mail.
     *
     * The mail frame reads what it is given as Markdown once more, and
     * leaves a block of HTML alone up to its first empty line. So the body
     * goes in as one block with no empty line in it; one inside a code
     * block is kept as a line break written out.
     */
    private static function html(string $markdown): string
    {
        $html = mb_trim(Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]));

        while (str_contains($html, "\n\n")) {
            $html = str_replace("\n\n", "\n&#10;", $html);
        }

        return "<div>\n{$html}\n</div>";
    }

    /**
     * Someone made up, to show what a broadcast looks like before it has
     * recipients. The address is the one a test goes to.
     *
     * @return Person
     */
    public static function samplePerson(string $email): array
    {
        return ['email' => $email, 'first_name' => 'Alex', 'last_name' => 'Morgan', 'company' => 'Acme Pty Ltd'];
    }

    /**
     * The text with the person's details in its merge fields. In Markdown
     * the details are escaped, so a name cannot add a link or a heading of
     * its own to the email. A field that is not one of ours is left as
     * written.
     *
     * @param  Person  $person
     */
    public static function merge(string $text, array $person, bool $asMarkdown): string
    {
        $values = [
            'first_name' => $person['first_name'],
            'last_name' => $person['last_name'],
            'name' => mb_trim("{$person['first_name']} {$person['last_name']}"),
            'company' => $person['company'],
            'email' => $person['email'],
        ];

        return (string) preg_replace_callback(
            '/\{\{\s*([a-z_]+)\s*(?:\|([^{}]*))?\}\}/',
            function (array $match) use ($values, $asMarkdown): string {
                if (! array_key_exists($match[1], $values)) {
                    return $match[0];
                }

                $value = mb_trim((string) $values[$match[1]]);
                $value = $value === '' ? mb_trim($match[2] ?? '') : $value;

                return $asMarkdown ? InboxMail::plain($value) : $value;
            },
            $text,
        );
    }
}
