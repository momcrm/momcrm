<?php

declare(strict_types=1);

use App\MailboxMessage\HtmlToText;

it('keeps the words and line breaks of an HTML email', function (): void {
    $html = <<<'HTML'
        <html>
          <head><title>Printer</title><style>p { color: red; }</style></head>
          <body>
            <!-- tracking -->
            <p>Hi&nbsp;team,</p>
            <p>The printer on level&nbsp;2 is <b>offline</b> &amp; out of toner.<br>Can someone come?</p>
            <ul><li>Tried turning it off</li><li>Tried a new cable</li></ul>
            <script>alert('hi')</script>
            <div>Kim</div>
          </body>
        </html>
        HTML;

    expect(HtmlToText::convert($html))->toBe(implode("\n", [
        'Hi team,',
        '',
        'The printer on level 2 is offline & out of toner.',
        'Can someone come?',
        '',
        '- Tried turning it off',
        '- Tried a new cable',
        '',
        'Kim',
    ]));
});

it('never lets markup through as text', function (): void {
    expect(HtmlToText::convert('<p>Hello <a href="https://example.test" onclick="steal()">there</a></p><img src=x onerror=alert(1)>'))
        ->toBe('Hello there');
});

it('hides everything after a style, script, head or comment that never closes, as a browser does', function (string $html, string $text): void {
    expect(HtmlToText::convert($html))->toBe($text);
})->with([
    'a style' => ['<p>Hello</p><style>p { color: red; }<p>never shown</p>', 'Hello'],
    'a comment' => ['<p>Hello</p><!-- <p>never shown</p>', 'Hello'],
    'a script closed in capitals' => ['<p>Hello</p><SCRIPT>steal()</Script ><p>Kim</p>', "Hello\n\nKim"],
    'a title inside a head' => ['<head><title>Printer</title></head><p>Hello</p>', 'Hello'],
]);

it('takes no longer over a large email made of tags that never close', function (string $html): void {
    $started = microtime(true);

    HtmlToText::convert($html);

    expect(microtime(true) - $started)->toBeLessThan(2.0);
})->with([
    'styles that never close' => [str_repeat('<style>', 140_000).'</stylx>'],
    'styles that nearly close' => [str_repeat('<style></styl>', 70_000)],
    'heads with a closing tag of another kind' => [str_repeat('<head>', 150_000).'</title>'],
    'comments that never close' => [str_repeat('<!--', 250_000).'>'],
]);
