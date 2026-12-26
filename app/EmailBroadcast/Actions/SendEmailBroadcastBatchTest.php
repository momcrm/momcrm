<?php

declare(strict_types=1);

use App\EmailBroadcast\Actions\SendEmailBroadcastBatch;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\Team\TeamEloquentModel;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;

/**
 * A broadcast that is going out, from a team called Bright Spark.
 */
function goingOut(array $attributes = []): EmailBroadcastEloquentModel
{
    $team = TeamEloquentModel::factory()->create(['name' => 'Bright Spark']);

    return EmailBroadcastEloquentModel::factory()->sending()->create([
        'team_id' => $team->id,
        'subject' => 'Hello {{first_name|there}}',
        'body' => "Hi {{first_name}},\n\nSee [our site](https://example.com/offers?a=1&b=2).",
        'reply_to' => 'sales@brightspark.test',
        ...$attributes,
    ]);
}

it('emails each waiting recipient once and is then done', function (): void {
    Mail::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    config(['mail.from.address' => 'hello@crm.test']);
    $broadcast = goingOut();
    $ada = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['email' => 'ada@acme.test', 'first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $anon = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['email' => 'info@acme.test', 'first_name' => null, 'last_name' => null]);
    $already = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create();

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(2);

    Mail::assertSentCount(2);
    Mail::assertSent(EmailBroadcastMail::class, function (EmailBroadcastMail $mail) use ($ada, $broadcast): bool {
        $preference = EmailPreferenceEloquentModel::query()->where('team_id', $broadcast->team_id)->where('email', 'ada@acme.test')->sole();

        return $mail->hasTo('ada@acme.test', 'Ada Lovelace')
            && $mail->hasFrom('hello@crm.test', 'Bright Spark')
            && $mail->hasReplyTo('sales@brightspark.test')
            && $mail->hasSubject('Hello Ada')
            && $mail->oneClickUrl === route('email-preferences.unsubscribe', $preference->token)
            && str_contains($mail->email->html, 'Hi Ada,')
            && str_contains($mail->email->html, e(route('email-broadcasts.open', $ada->token)))
            && str_contains($mail->email->html, 'href="'.e(route('email-preferences.show', $preference->token)).'"')
            && ! str_contains($mail->email->html, 'href="https://example.com')
            && str_contains($mail->email->text, 'https://example.com/offers?a=1&b=2')
            && str_contains($mail->email->text, route('email-preferences.show', $preference->token));
    });
    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('info@acme.test') && $mail->hasSubject('Hello there'));

    expect($ada->refresh()->only(['status', 'error']))->toBe(['status' => 'sent', 'error' => null])
        ->and($ada->sent_at?->toDateTimeString())->toBe('2026-12-24 09:00:00')
        ->and($anon->refresh()->status)->toBe('sent')
        ->and($already->refresh()->status)->toBe('sent')
        ->and($broadcast->refresh()->status)->toBe('sent')
        ->and($broadcast->finished_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
});

it('tells mail programs where to unsubscribe the person in one click', function (): void {
    $broadcast = goingOut();
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['email' => 'ada@acme.test']);
    $preference = EmailPreferenceEloquentModel::factory()->subscribed()->create(['team_id' => $broadcast->team_id, 'email' => 'ada@acme.test']);
    $sent = [];
    Event::listen(MessageSending::class, function (MessageSending $event) use (&$sent): void {
        $sent[] = $event->message;
    });

    SendEmailBroadcastBatch::forBroadcast($broadcast->id);

    expect($sent)->toHaveCount(1)
        ->and($sent[0]->getHeaders()->getHeaderBody('List-Unsubscribe'))->toBe('<'.route('email-preferences.unsubscribe', $preference->token).'>')
        ->and($sent[0]->getHeaders()->getHeaderBody('List-Unsubscribe-Post'))->toBe('List-Unsubscribe=One-Click')
        ->and($sent[0]->getHtmlBody())->toContain('Hi ')
        ->and($sent[0]->getTextBody())->toContain('Unsubscribe: '.route('email-preferences.show', $preference->token));
});

it('sends no more in a batch than may go in a minute, and stays going out', function (): void {
    Mail::fake();
    config(['marketing.broadcasts.per_minute' => 2]);
    $broadcast = goingOut();
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->count(3)->create();

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(2)
        ->and($broadcast->refresh()->status)->toBe('sending')
        ->and(EmailBroadcastRecipientEloquentModel::query()->where('status', 'pending')->count())->toBe(1);

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(1)
        ->and($broadcast->refresh()->status)->toBe('sent');
    Mail::assertSentCount(3);
});

it('skips someone who unsubscribed after the recipients were picked', function (): void {
    Mail::fake();
    $broadcast = goingOut();
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['email' => 'out@acme.test']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $broadcast->team_id, 'email' => 'out@acme.test']);

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(0);

    Mail::assertNothingSent();
    expect($recipient->refresh()->only(['status', 'error']))->toBe(['status' => 'skipped', 'error' => 'They unsubscribed before it was sent.'])
        ->and($broadcast->refresh()->status)->toBe('sent');
});

it('keeps going when the mail server refuses one email', function (): void {
    $broadcast = goingOut();
    $refused = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['id' => '00000000-0000-7000-8000-000000000001', 'email' => 'refused@acme.test']);
    $fine = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['id' => '00000000-0000-7000-8000-000000000002', 'email' => 'fine@acme.test']);
    Event::listen(MessageSending::class, function (MessageSending $event): void {
        if ($event->message->getTo()[0]->getAddress() === 'refused@acme.test') {
            throw new RuntimeException('550 mailbox unavailable');
        }
    });
    Exceptions::fake();

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(1);

    Exceptions::assertReported(RuntimeException::class);
    expect($refused->refresh()->only(['status', 'error']))->toBe(['status' => 'failed', 'error' => 'The mail server did not take this email.'])
        ->and($fine->refresh()->status)->toBe('sent')
        ->and($broadcast->refresh()->status)->toBe('sent');
});

it('never sends again to someone a stopped worker was cut short on', function (): void {
    Mail::fake();
    $broadcast = goingOut();
    $interrupted = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create(['status' => 'sending']);

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(0);

    Mail::assertNothingSent();
    expect($interrupted->refresh()->only(['status', 'error']))->toBe(['status' => 'failed', 'error' => 'Sending was interrupted, so it is not known whether this email went.']);
});

it('sends nothing for a broadcast that is not going out, a suspended team, or with broadcasts turned off', function (): void {
    Mail::fake();
    $cancelled = goingOut(['status' => 'cancelled']);
    EmailBroadcastRecipientEloquentModel::factory()->of($cancelled)->create();
    $suspended = goingOut();
    EmailBroadcastRecipientEloquentModel::factory()->of($suspended)->create();
    TeamEloquentModel::query()->whereKey($suspended->team_id)->update(['suspended_at' => now()]);
    $off = goingOut();
    EmailBroadcastRecipientEloquentModel::factory()->of($off)->create();

    expect(SendEmailBroadcastBatch::forBroadcast($cancelled->id))->toBe(0)
        ->and(SendEmailBroadcastBatch::forBroadcast($suspended->id))->toBe(0);

    config(['marketing.broadcasts.enabled' => false]);

    expect(SendEmailBroadcastBatch::forBroadcast($off->id))->toBe(0)
        ->and(SendEmailBroadcastBatch::forBroadcast('00000000-0000-7000-8000-000000000000'))->toBe(0)
        ->and($suspended->refresh()->status)->toBe('sending')
        ->and(EmailBroadcastRecipientEloquentModel::query()->where('status', 'pending')->count())->toBe(3);
    Mail::assertNothingSent();
});

it('waits while the team has no postal address, and carries on once it has one', function (): void {
    Mail::fake();
    $broadcast = goingOut();
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create();
    $team = TeamEloquentModel::query()->whereKey($broadcast->team_id);
    $team->update(['billing_address' => ' ']);

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(0)
        ->and($broadcast->refresh()->status)->toBe('sending');
    Mail::assertNothingSent();

    $team->update(['billing_address' => '1 High St, Perth WA']);

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(1);
});
