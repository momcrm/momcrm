<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastTracking;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use Illuminate\Support\Facades\Date;

use function Pest\Laravel\get;

it('keeps that a link was followed and sends the reader on', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->sent()->create();
    $url = 'https://example.com/offers?a=1&b=two words';

    get(EmailBroadcastTracking::clickUrl($recipient->token, $url))->assertRedirect($url);
    get(EmailBroadcastTracking::clickUrl($recipient->token, $url))->assertRedirect($url);

    expect($recipient->refresh()->clicks)->toBe(2)
        ->and($recipient->clicked_at?->toDateTimeString())->toBe('2026-12-24 09:00:00')
        // Following a link shows the email was opened, even where pictures are not loaded.
        ->and($recipient->opened_at)->not->toBeNull();
});

it('sends nobody on to an address the app did not sign', function (): void {
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->sent()->create();
    $other = EmailBroadcastRecipientEloquentModel::factory()->sent()->create();
    $signed = EmailBroadcastTracking::clickUrl($recipient->token, 'https://example.com');
    parse_str((string) parse_url($signed, PHP_URL_QUERY), $query);

    get(route('email-broadcasts.click', ['token' => $recipient->token, 'u' => 'https://evil.test', 's' => $query['s']]))->assertNotFound();
    get(route('email-broadcasts.click', ['token' => $other->token, 'u' => 'https://example.com', 's' => $query['s']]))->assertNotFound();
    get(route('email-broadcasts.click', ['token' => $recipient->token, 'u' => 'https://example.com']))->assertNotFound();

    expect($recipient->refresh()->clicks)->toBe(0);
});

it('does not know a token nobody has', function (): void {
    get(EmailBroadcastTracking::clickUrl(str_repeat('a', 40), 'https://example.com'))->assertNotFound();
});
