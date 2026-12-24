<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastTracking;

it('sends web links by way of the app and adds the picture that tells of an opening', function (): void {
    $token = str_repeat('a', 40);
    $html = '<html><body><a class="x" href="https://example.com/a?b=1&amp;c=2">A</a> <a href="mailto:ada@acme.test">B</a> <a href="https://crm.test/stop">C</a> <A HREF="http://example.com">D</A></body></html>';

    $tracked = EmailBroadcastTracking::track($html, $token, ['https://crm.test/stop']);

    expect($tracked)
        ->toContain('<a class="x" href="'.e(EmailBroadcastTracking::clickUrl($token, 'https://example.com/a?b=1&c=2')).'">A</a>')
        ->toContain('<a href="mailto:ada@acme.test">B</a>')
        ->toContain('<a href="https://crm.test/stop">C</a>')
        ->toContain('<A HREF="'.e(EmailBroadcastTracking::clickUrl($token, 'http://example.com')).'">D</A>')
        ->toContain('<img src="'.e(EmailBroadcastTracking::openUrl($token)).'" width="1" height="1" alt="" style="border: 0;"></body>');
});

it('adds the picture at the end of HTML that has no body', function (): void {
    expect(EmailBroadcastTracking::track('<p>Hi</p>', str_repeat('a', 40)))->toStartWith('<p>Hi</p><img src="');
});

it('knows a link it signed from one it did not', function (): void {
    $token = str_repeat('a', 40);
    parse_str((string) parse_url(EmailBroadcastTracking::clickUrl($token, 'https://example.com'), PHP_URL_QUERY), $query);

    expect($query['u'])->toBe('https://example.com')
        ->and(EmailBroadcastTracking::isSigned($token, 'https://example.com', (string) $query['s']))->toBeTrue()
        ->and(EmailBroadcastTracking::isSigned($token, 'https://example.com/', (string) $query['s']))->toBeFalse()
        ->and(EmailBroadcastTracking::isSigned(str_repeat('b', 40), 'https://example.com', (string) $query['s']))->toBeFalse()
        ->and(EmailBroadcastTracking::isSigned($token, 'https://example.com', ''))->toBeFalse();
});
