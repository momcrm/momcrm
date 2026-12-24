<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastTracking;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailScore\Actions\FindEmailScore;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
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

it('keeps that a link in an email of a sequence was followed', function (): void {
    $member = EmailSequenceMemberEloquentModel::factory()->create();
    $step = EmailSequenceStepEloquentModel::factory()->create(['email_sequence_id' => $member->email_sequence_id]);
    $send = EmailSequenceSendEloquentModel::factory()->of($step, $member)->create();

    get(EmailBroadcastTracking::clickUrl($send->token, 'https://example.com/a'))->assertRedirect('https://example.com/a');
    get(route('email-broadcasts.click', ['token' => $send->token, 'u' => 'https://evil.test', 's' => 'nope']))->assertNotFound();

    expect($send->refresh()->clicks)->toBe(1)
        ->and($send->clicked_at)->not->toBeNull()
        ->and($send->opened_at)->not->toBeNull();
});

it('gives the address points the first time a link in each email is followed', function (): void {
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->create(['email' => 'ada@acme.test']);
    $opened = EmailBroadcastRecipientEloquentModel::factory()->create(['team_id' => $recipient->team_id, 'email' => 'kim@acme.test']);
    $member = EmailSequenceMemberEloquentModel::factory()->create(['email' => 'zoe@acme.test']);
    $step = EmailSequenceStepEloquentModel::factory()->create(['email_sequence_id' => $member->email_sequence_id]);
    $send = EmailSequenceSendEloquentModel::factory()->of($step, $member)->create();

    // A link followed in an email not yet known to be opened is an opening too: three points and one.
    get(EmailBroadcastTracking::clickUrl($recipient->token, 'https://example.com/a'));
    get(EmailBroadcastTracking::clickUrl($recipient->token, 'https://example.com/b'));
    get(route('email-broadcasts.open', $recipient->token));

    // Opened first, then a link followed: one point, then three.
    get(route('email-broadcasts.open', $opened->token));
    get(EmailBroadcastTracking::clickUrl($opened->token, 'https://example.com/a'));

    get(EmailBroadcastTracking::clickUrl($send->token, 'https://example.com/a'));
    // An address nobody signed earns nothing.
    get(route('email-broadcasts.click', ['token' => $send->token, 'u' => 'https://evil.test', 's' => 'nope']));

    expect(FindEmailScore::forAddress($recipient->team_id, 'ada@acme.test'))->toBe(4)
        ->and(FindEmailScore::forAddress($recipient->team_id, 'kim@acme.test'))->toBe(4)
        ->and(FindEmailScore::forAddress($send->team_id, 'zoe@acme.test'))->toBe(4);
});
