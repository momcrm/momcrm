<?php

declare(strict_types=1);

use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailScore\EmailScoreEloquentModel;
use App\EmailSequence\Actions\FindEmailSequence;
use App\EmailSequence\Actions\SendEmailSequenceBatch;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Team\Actions\FindTeam;
use App\Team\TeamEloquentModel;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;

/**
 * A sequence that is on, from a team called Bright Spark, with two steps:
 * the first sent at once and the second three days after it.
 *
 * @return array{EmailSequenceEloquentModel, EmailSequenceStepEloquentModel, EmailSequenceStepEloquentModel}
 */
function drip(): array
{
    $team = TeamEloquentModel::factory()->create(['name' => 'Bright Spark']);
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $team->id, 'reply_to' => 'sales@brightspark.test']);

    return [
        $sequence,
        EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create(['subject' => 'Welcome {{first_name|there}}', 'body' => 'Hi {{first_name}}, see [our site](https://example.com/start).']),
        EmailSequenceStepEloquentModel::factory()->of($sequence, 1, 3 * 24 * 60)->create(['subject' => 'Still there?', 'body' => 'Second email.']),
    ];
}

/**
 * Sends the sequence's due emails, as a run of the sequence does.
 */
function sendDue(EmailSequenceEloquentModel $sequence): int
{
    return SendEmailSequenceBatch::forSequence(FindEmailSequence::byId($sequence->id), FindTeam::byId($sequence->team_id));
}

it('sends each person whose email is due their next step, and sets when the one after is due', function (): void {
    Mail::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    config(['mail.from.address' => 'hello@crm.test']);
    [$sequence, $first, $second] = drip();
    $ada = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'ada@acme.test', 'first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $later = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['next_send_at' => '2026-12-24 09:00:01']);

    expect(sendDue($sequence))->toBe(1);

    $send = EmailSequenceSendEloquentModel::query()->sole();
    $preference = EmailPreferenceEloquentModel::query()->where('team_id', $sequence->team_id)->where('email', 'ada@acme.test')->sole();

    Mail::assertSentCount(1);
    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('ada@acme.test', 'Ada Lovelace')
        && $mail->hasFrom('hello@crm.test', 'Bright Spark')
        && $mail->hasReplyTo('sales@brightspark.test')
        && $mail->hasSubject('Welcome Ada')
        && $mail->recipientId === $send->id
        && $mail->oneClickUrl === route('email-preferences.unsubscribe', $preference->token)
        && str_contains($mail->email->html, 'Hi Ada, see')
        && str_contains($mail->email->html, e(route('email-broadcasts.open', $send->token)))
        && str_contains($mail->email->html, '/e/c/'.$send->token)
        && str_contains($mail->email->html, 'href="'.e(route('email-preferences.show', $preference->token)).'"'));

    expect($send->only(['email_sequence_id', 'email_sequence_step_id', 'email_sequence_member_id', 'team_id', 'status', 'error']))->toBe([
        'email_sequence_id' => $sequence->id,
        'email_sequence_step_id' => $first->id,
        'email_sequence_member_id' => $ada->id,
        'team_id' => $sequence->team_id,
        'status' => 'sent',
        'error' => null,
    ])
        ->and($send->sent_at?->toDateTimeString())->toBe('2026-12-24 09:00:00')
        ->and($ada->refresh()->only(['status', 'position']))->toBe(['status' => 'active', 'position' => 1])
        ->and($ada->next_send_at?->toDateTimeString())->toBe('2026-12-27 09:00:00')
        ->and($later->refresh()->position)->toBe(0);

    // Nothing more is due until the second step's time comes.
    expect(sendDue($sequence))->toBe(0);

    Date::setTestNow('2026-12-27 09:00:00');

    expect(sendDue($sequence))->toBe(2);

    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('ada@acme.test') && $mail->hasSubject('Still there?'));

    expect($ada->refresh()->only(['status', 'position', 'next_send_at']))->toBe(['status' => 'finished', 'position' => 2, 'next_send_at' => null])
        ->and($ada->finished_at?->toDateTimeString())->toBe('2026-12-27 09:00:00')
        ->and(EmailSequenceSendEloquentModel::query()->where('email_sequence_step_id', $second->id)->where('status', 'sent')->count())->toBe(1);

    expect(sendDue($sequence))->toBe(0);
    Mail::assertSentCount(3);
});

it('tells mail programs where to unsubscribe the person in one click', function (): void {
    [$sequence] = drip();
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'ada@acme.test']);
    $preference = EmailPreferenceEloquentModel::factory()->subscribed()->create(['team_id' => $sequence->team_id, 'email' => 'ada@acme.test']);
    $sent = [];
    Event::listen(MessageSending::class, function (MessageSending $event) use (&$sent): void {
        $sent[] = $event->message;
    });

    sendDue($sequence);

    expect($sent)->toHaveCount(1)
        ->and($sent[0]->getHeaders()->getHeaderBody('List-Unsubscribe'))->toBe('<'.route('email-preferences.unsubscribe', $preference->token).'>')
        ->and($sent[0]->getHeaders()->getHeaderBody('List-Unsubscribe-Post'))->toBe('List-Unsubscribe=One-Click')
        ->and($sent[0]->getTextBody())->toContain('Unsubscribe: '.route('email-preferences.show', $preference->token));
});

it('stops someone who has unsubscribed instead of sending to them', function (): void {
    Mail::fake();
    [$sequence] = drip();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'ada@acme.test']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $sequence->team_id, 'email' => 'ada@acme.test']);

    expect(sendDue($sequence))->toBe(0)
        // They are where they were, for if they subscribe again.
        ->and($member->refresh()->only(['status', 'stop_reason', 'position']))->toBe(['status' => 'stopped', 'stop_reason' => 'unsubscribed', 'position' => 0])
        ->and(EmailSequenceSendEloquentModel::query()->count())->toBe(0);

    Mail::assertNothingSent();
});

it('does not try a step again when the mail server will not take it', function (): void {
    Exceptions::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    [$sequence] = drip();
    $bad = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'bad@acme.test', 'next_send_at' => '2026-12-24 08:00:00']);
    $good = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'good@acme.test']);
    Event::listen(MessageSending::class, function (MessageSending $event): void {
        if (array_key_first($event->message->getTo()) !== null && $event->message->getTo()[0]->getAddress() === 'bad@acme.test') {
            throw new RuntimeException('Mailbox unavailable');
        }
    });

    expect(sendDue($sequence))->toBe(1)
        ->and(EmailSequenceSendEloquentModel::query()->where('email_sequence_member_id', $bad->id)->sole()->only(['status', 'error']))->toBe(['status' => 'failed', 'error' => 'The mail server did not take this email.'])
        // They go on to the next step all the same.
        ->and($bad->refresh()->only(['status', 'position']))->toBe(['status' => 'active', 'position' => 1])
        ->and(EmailSequenceSendEloquentModel::query()->where('email_sequence_member_id', $good->id)->sole()->status)->toBe('sent');

    Exceptions::assertReported(RuntimeException::class);

    expect(sendDue($sequence))->toBe(0);
});

it('sends no more in a batch than may go in a minute, the longest waiting first', function (): void {
    Mail::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    config(['marketing.broadcasts.per_minute' => 2]);
    [$sequence] = drip();
    $newest = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['next_send_at' => '2026-12-24 08:59:00']);
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['next_send_at' => '2026-12-24 08:00:00']);
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['next_send_at' => '2026-12-24 07:00:00']);

    expect(sendDue($sequence))->toBe(2)
        ->and($newest->refresh()->position)->toBe(0);

    expect(sendDue($sequence))->toBe(1)
        ->and($newest->refresh()->position)->toBe(1);

    Mail::assertSentCount(3);
});

it('finishes someone whose next step is no longer there', function (): void {
    Mail::fake();
    [$sequence] = drip();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['position' => 2]);

    expect(sendDue($sequence))->toBe(0)
        ->and($member->refresh()->only(['status', 'position', 'next_send_at']))->toBe(['status' => 'finished', 'position' => 2, 'next_send_at' => null]);

    Mail::assertNothingSent();
});

it('never sends again a step that was cut short', function (): void {
    Mail::fake();
    [$sequence, $first] = drip();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['position' => 1, 'next_send_at' => now()->addDays(3)]);
    $cutShort = EmailSequenceSendEloquentModel::factory()->of($first, $member)->sending()->create();

    expect(sendDue($sequence))->toBe(0)
        ->and($cutShort->refresh()->only(['status', 'error']))->toBe(['status' => 'failed', 'error' => 'Sending was interrupted, so it is not known whether this email went.']);

    Mail::assertNothingSent();
});

it('sends nothing for people who finished or were stopped', function (): void {
    Mail::fake();
    [$sequence] = drip();
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->finished(2)->create(['next_send_at' => now()->subDay()]);
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->stopped()->create(['next_send_at' => now()->subDay()]);
    EmailSequenceMemberEloquentModel::factory()->create();

    expect(sendDue($sequence))->toBe(0);

    Mail::assertNothingSent();
});

it('sends a step only to those its condition holds for, and moves the others past it', function (): void {
    Mail::fake();
    Date::setTestNow('2026-12-27 09:00:00');
    [$sequence, $first, $second] = drip();
    $second->update(['condition' => 'not_opened', 'condition_step_id' => $first->id]);
    $third = EmailSequenceStepEloquentModel::factory()->of($sequence, 2, 60)->create();
    $opened = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'opened@acme.test', 'position' => 1]);
    $unopened = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'unopened@acme.test', 'position' => 1]);
    EmailSequenceSendEloquentModel::factory()->of($first, $opened)->create(['opened_at' => now()->subDay()]);
    EmailSequenceSendEloquentModel::factory()->of($first, $unopened)->create();

    expect(sendDue($sequence))->toBe(1);

    Mail::assertSentCount(1);
    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('unopened@acme.test') && $mail->hasSubject('Still there?'));

    $passed = EmailSequenceSendEloquentModel::query()->where('email_sequence_step_id', $second->id)->where('email_sequence_member_id', $opened->id)->sole();

    expect($passed->only(['status', 'sent_at', 'error']))->toBe(['status' => 'skipped', 'sent_at' => null, 'error' => null])
        // They wait for the step after, as long as it says, from now.
        ->and($opened->refresh()->only(['status', 'position']))->toBe(['status' => 'active', 'position' => 2])
        ->and($opened->next_send_at?->toDateTimeString())->toBe('2026-12-27 10:00:00')
        ->and($unopened->refresh()->position)->toBe(2)
        ->and(EmailSequenceSendEloquentModel::query()->where('email_sequence_step_id', $second->id)->where('email_sequence_member_id', $unopened->id)->sole()->status)->toBe('sent');

    // Passing a step by is not left as an email cut short.
    Date::setTestNow('2026-12-27 10:00:00');

    expect(sendDue($sequence))->toBe(2)
        ->and($passed->refresh()->status)->toBe('skipped')
        ->and(EmailSequenceSendEloquentModel::query()->where('email_sequence_step_id', $third->id)->where('status', 'sent')->count())->toBe(2);
});

it('finishes someone who passes the last step by', function (): void {
    Mail::fake();
    [$sequence, , $second] = drip();
    $second->update(['condition' => 'score_at_least', 'condition_score' => 10]);
    $cold = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'cold@acme.test', 'position' => 1]);
    $hot = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'hot@acme.test', 'position' => 1]);
    EmailScoreEloquentModel::factory()->create(['team_id' => $sequence->team_id, 'email' => 'hot@acme.test', 'score' => 10]);

    expect(sendDue($sequence))->toBe(1)
        ->and($cold->refresh()->only(['status', 'position', 'next_send_at']))->toBe(['status' => 'finished', 'position' => 2, 'next_send_at' => null])
        ->and($hot->refresh()->status)->toBe('finished');

    Mail::assertSentCount(1);
    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('hot@acme.test'));
});

it('passing steps by does not use up what may be sent in a minute', function (): void {
    Mail::fake();
    config(['marketing.broadcasts.per_minute' => 1]);
    [$sequence, $first] = drip();
    $first->update(['condition' => 'score_at_least', 'condition_score' => 5]);
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->count(3)->create(['next_send_at' => now()->subHour()]);
    EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'hot@acme.test']);
    EmailScoreEloquentModel::factory()->create(['team_id' => $sequence->team_id, 'email' => 'hot@acme.test', 'score' => 5]);

    expect(sendDue($sequence))->toBe(1)
        ->and(EmailSequenceSendEloquentModel::query()->where('status', 'skipped')->count())->toBe(3);

    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('hot@acme.test'));
});
