<?php

declare(strict_types=1);

use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailSequence\Actions\ActivateEmailSequence;
use App\EmailSequence\Actions\FindEmailSequence;
use App\EmailSequence\Actions\PauseEmailSequence;
use App\EmailSequence\Actions\RunEmailSequence;
use App\EmailSequence\Actions\RunEmailSequences;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequence\Jobs\RunEmailSequenceJob;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\Team\TeamEloquentModel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\artisan;

/**
 * A sequence that is on for a segment with one lead in it, with one step
 * sent an hour after joining.
 */
function running(array $attributes = []): EmailSequenceEloquentModel
{
    $segment = SegmentEloquentModel::factory()->create();
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'ada@acme.test']);
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->active()->create($attributes);
    EmailSequenceStepEloquentModel::factory()->of($sequence, 0, 60)->create();

    return $sequence;
}

it('takes people from the segment, then sends them each step when it is due', function (): void {
    Mail::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    $sequence = running();

    expect(RunEmailSequence::forSequence($sequence->id))->toBe(0)
        ->and(EmailSequenceMemberEloquentModel::query()->sole()->next_send_at?->toDateTimeString())->toBe('2026-12-24 10:00:00');

    Date::setTestNow('2026-12-24 09:59:00');
    expect(RunEmailSequence::forSequence($sequence->id))->toBe(0);

    Date::setTestNow('2026-12-24 10:00:00');
    expect(RunEmailSequence::forSequence($sequence->id))->toBe(1)
        ->and(EmailSequenceMemberEloquentModel::query()->sole()->status)->toBe('finished');

    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('ada@acme.test'));
});

it('looks at the segment again only every ten minutes', function (): void {
    Mail::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    $sequence = running();
    RunEmailSequence::forSequence($sequence->id);
    LeadEloquentModel::factory()->create(['team_id' => $sequence->team_id, 'email' => 'kim@acme.test']);

    Date::setTestNow('2026-12-24 09:09:59');
    RunEmailSequence::forSequence($sequence->id);

    expect(EmailSequenceMemberEloquentModel::query()->count())->toBe(1);

    Date::setTestNow('2026-12-24 09:10:00');
    RunEmailSequence::forSequence($sequence->id);

    expect(EmailSequenceMemberEloquentModel::query()->pluck('email')->sort()->values()->all())->toBe(['ada@acme.test', 'kim@acme.test'])
        ->and($sequence->refresh()->checked_at?->toDateTimeString())->toBe('2026-12-24 09:10:00');
});

it('does nothing for a sequence that is not on, a suspended team, or with marketing emails turned off', function (): void {
    Mail::fake();
    $draft = running(['status' => 'draft']);
    $paused = running(['status' => 'paused']);
    $suspended = running();
    TeamEloquentModel::query()->whereKey($suspended->team_id)->update(['suspended_at' => now()]);

    expect(RunEmailSequence::forSequence($draft->id))->toBe(0)
        ->and(RunEmailSequence::forSequence($paused->id))->toBe(0)
        ->and(RunEmailSequence::forSequence($suspended->id))->toBe(0)
        ->and(RunEmailSequence::forSequence('01a2a57e-0000-7000-8000-000000000000'))->toBe(0);

    config(['marketing.broadcasts.enabled' => false]);

    expect(RunEmailSequence::forSequence(running()->id))->toBe(0)
        ->and(EmailSequenceMemberEloquentModel::query()->count())->toBe(0);
});

it('pauses a sequence whose segment was deleted', function (): void {
    Mail::fake();
    $sequence = running();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();
    SegmentEloquentModel::query()->withoutGlobalScopes()->whereKey($sequence->segment_id)->delete();

    expect(RunEmailSequence::forSequence($sequence->id))->toBe(0)
        ->and($sequence->refresh()->only(['status', 'segment_id']))->toBe(['status' => 'paused', 'segment_id' => null])
        ->and($member->refresh()->status)->toBe('active');

    Mail::assertNothingSent();
});

it('is turned on, paused and turned on again', function (): void {
    Queue::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    $sequence = EmailSequenceEloquentModel::factory()->create();

    $on = ActivateEmailSequence::fromEmailSequence(FindEmailSequence::byId($sequence->id));

    expect($on->getStatus()->toEnum()->value)->toBe('active')
        ->and($sequence->refresh()->started_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
    Queue::assertPushed(RunEmailSequenceJob::class, fn (RunEmailSequenceJob $job): bool => $job->sequenceId === $sequence->id);

    // Turning on what is on changes nothing.
    ActivateEmailSequence::fromEmailSequence($on);
    Queue::assertPushed(RunEmailSequenceJob::class, 1);

    $sequence->update(['checked_at' => now()]);
    Date::setTestNow('2026-12-25 09:00:00');

    expect(PauseEmailSequence::fromEmailSequence(FindEmailSequence::byId($sequence->id))->getStatus()->toEnum()->value)->toBe('paused');

    ActivateEmailSequence::fromEmailSequence(FindEmailSequence::byId($sequence->id));

    // When it was first turned on is kept, and its segment is looked at afresh.
    expect($sequence->refresh()->only(['status', 'checked_at']))->toBe(['status' => 'active', 'checked_at' => null])
        ->and($sequence->started_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
    Queue::assertPushed(RunEmailSequenceJob::class, 2);
});

it('does not pause a sequence that is not on', function (): void {
    $draft = EmailSequenceEloquentModel::factory()->create();

    expect(PauseEmailSequence::fromEmailSequence(FindEmailSequence::byId($draft->id))->getStatus()->toEnum()->value)->toBe('draft');
});

it('queues a run of every sequence that is on', function (): void {
    Queue::fake();
    $first = EmailSequenceEloquentModel::factory()->active()->create();
    $second = EmailSequenceEloquentModel::factory()->active()->create();
    EmailSequenceEloquentModel::factory()->paused()->create();
    EmailSequenceEloquentModel::factory()->create();

    expect(RunEmailSequences::run())->toBe(2);

    Queue::assertPushed(RunEmailSequenceJob::class, 2);
    Queue::assertPushed(RunEmailSequenceJob::class, fn (RunEmailSequenceJob $job): bool => $job->sequenceId === $first->id);
    Queue::assertPushed(RunEmailSequenceJob::class, fn (RunEmailSequenceJob $job): bool => $job->sequenceId === $second->id);
});

it('queues nothing when marketing emails are turned off', function (): void {
    Queue::fake();
    config(['marketing.broadcasts.enabled' => false]);
    EmailSequenceEloquentModel::factory()->active()->create();

    expect(RunEmailSequences::run())->toBe(0);

    Queue::assertNothingPushed();
});

it('runs as a command', function (): void {
    Queue::fake();
    EmailSequenceEloquentModel::factory()->active()->create();

    artisan('sequences:run')->expectsOutputToContain('1 sequences moved along.')->assertSuccessful();

    Queue::assertPushed(RunEmailSequenceJob::class, 1);
});

it('moves a sequence along when its job runs', function (): void {
    Mail::fake();
    $sequence = running();

    new RunEmailSequenceJob($sequence->id)->handle();

    expect(EmailSequenceMemberEloquentModel::query()->count())->toBe(1)
        ->and(new RunEmailSequenceJob($sequence->id)->uniqueId())->toBe($sequence->id);
});

it('waits while the team has no postal address', function (): void {
    Mail::fake();
    $sequence = running();
    TeamEloquentModel::query()->whereKey($sequence->team_id)->update(['billing_address' => null]);

    expect(RunEmailSequence::forSequence($sequence->id))->toBe(0)
        ->and($sequence->refresh()->status)->toBe('active')
        ->and(EmailSequenceMemberEloquentModel::query()->count())->toBe(0);
    Mail::assertNothingSent();
});
