<?php

declare(strict_types=1);

use App\EmailBroadcast\Actions\RunEmailBroadcasts;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Jobs\SendEmailBroadcastBatchJob;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\artisan;

it('begins scheduled broadcasts whose time has come and leaves those to come', function (): void {
    Queue::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    $segment = SegmentEloquentModel::factory()->create(['name' => 'Newsletter']);
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'ada@acme.test']);
    $due = EmailBroadcastEloquentModel::factory()->to($segment)->scheduled('2026-12-24 08:59:00')->create();
    $later = EmailBroadcastEloquentModel::factory()->to($segment)->scheduled('2026-12-24 09:01:00')->create();
    $draft = EmailBroadcastEloquentModel::factory()->to($segment)->create();

    expect(RunEmailBroadcasts::run())->toBe(1)
        ->and($due->refresh()->status)->toBe('sending')
        ->and($later->refresh()->status)->toBe('scheduled')
        ->and($draft->refresh()->status)->toBe('draft')
        ->and(EmailBroadcastRecipientEloquentModel::query()->where('email_broadcast_id', $due->id)->pluck('email')->all())->toBe(['ada@acme.test']);

    Queue::assertPushed(SendEmailBroadcastBatchJob::class, 1);
    Queue::assertPushed(SendEmailBroadcastBatchJob::class, fn (SendEmailBroadcastBatchJob $job): bool => $job->broadcastId === $due->id);
});

it('queues the next batch of each broadcast that is going out', function (): void {
    Queue::fake();
    $first = EmailBroadcastEloquentModel::factory()->sending()->create();
    $second = EmailBroadcastEloquentModel::factory()->sending()->create();
    EmailBroadcastEloquentModel::factory()->sent()->create();

    expect(RunEmailBroadcasts::run())->toBe(2);

    Queue::assertPushed(SendEmailBroadcastBatchJob::class, 2);
    Queue::assertPushed(SendEmailBroadcastBatchJob::class, fn (SendEmailBroadcastBatchJob $job): bool => $job->broadcastId === $first->id);
    Queue::assertPushed(SendEmailBroadcastBatchJob::class, fn (SendEmailBroadcastBatchJob $job): bool => $job->broadcastId === $second->id);
});

it('does nothing when broadcasts are turned off', function (): void {
    Queue::fake();
    config(['marketing.broadcasts.enabled' => false]);
    $due = EmailBroadcastEloquentModel::factory()->scheduled('2020-01-01 00:00:00')->create();
    EmailBroadcastEloquentModel::factory()->sending()->create();

    expect(RunEmailBroadcasts::run())->toBe(0)
        ->and($due->refresh()->status)->toBe('scheduled');

    Queue::assertNothingPushed();
});

it('runs as a command', function (): void {
    Queue::fake();
    EmailBroadcastEloquentModel::factory()->sending()->create();

    artisan('broadcasts:run')->expectsOutputToContain('1 broadcasts moved along.')->assertSuccessful();

    Queue::assertPushed(SendEmailBroadcastBatchJob::class, 1);
});
