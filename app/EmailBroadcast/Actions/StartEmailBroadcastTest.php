<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\EmailBroadcast\Actions\FindEmailBroadcast;
use App\EmailBroadcast\Actions\StartEmailBroadcast;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Jobs\SendEmailBroadcastBatchJob;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\Team\TeamEloquentModel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;

function startBroadcast(EmailBroadcastEloquentModel $broadcast): EmailBroadcastEloquentModel
{
    StartEmailBroadcast::fromEmailBroadcast(FindEmailBroadcast::byId($broadcast->id));

    return $broadcast->refresh();
}

it("picks the segment's people who can be emailed, each address once, and queues the first batch", function (): void {
    Queue::fake([SendEmailBroadcastBatchJob::class]);
    Date::setTestNow('2026-12-24 09:00:00');
    $segment = SegmentEloquentModel::factory()->create(['name' => 'Newsletter', 'filters' => ['search' => 'acme']]);
    $teamId = $segment->team_id;
    $ada = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'Ada@Acme.test', 'organization' => 'Acme']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'ada@acme.test', 'organization' => 'Acme']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'out@acme.test', 'organization' => 'Acme']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => null, 'organization' => 'Acme']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'someone@other.test', 'organization' => 'Other']);
    LeadEloquentModel::factory()->create(['email' => 'elsewhere@acme.test', 'organization' => 'Acme']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $teamId, 'email' => 'out@acme.test']);

    $broadcast = startBroadcast(EmailBroadcastEloquentModel::factory()->to($segment)->create());

    expect($broadcast->only(['status', 'segment_name']))->toBe(['status' => 'sending', 'segment_name' => 'Newsletter'])
        ->and($broadcast->started_at?->toDateTimeString())->toBe('2026-12-24 09:00:00')
        ->and($broadcast->finished_at)->toBeNull();

    $recipients = EmailBroadcastRecipientEloquentModel::query()->where('email_broadcast_id', $broadcast->id)->get();

    expect($recipients)->toHaveCount(1)
        ->and($recipients[0]->only(['team_id', 'email', 'first_name', 'last_name', 'company', 'record_type', 'record_id', 'status']))->toBe([
            'team_id' => $teamId,
            'email' => 'ada@acme.test',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'company' => 'Acme',
            'record_type' => 'lead',
            'record_id' => $ada->id,
            'status' => 'pending',
        ])
        ->and($recipients[0]->token)->toMatch('/^[A-Za-z0-9]{40}$/');

    Queue::assertPushedTimes(SendEmailBroadcastBatchJob::class, 1);
    Queue::assertPushed(fn (SendEmailBroadcastBatchJob $job): bool => $job->broadcastId === $broadcast->id);
});

it('picks contacts with the company they are at', function (): void {
    Queue::fake([SendEmailBroadcastBatchJob::class]);
    $segment = SegmentEloquentModel::factory()->ofContacts()->create();
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $segment->team_id, 'name' => 'Acme']);
    $grace = ContactEloquentModel::factory()->create(['team_id' => $segment->team_id, 'customer_id' => $acme->id, 'first_name' => 'Grace', 'last_name' => 'Hopper', 'email' => 'grace@acme.test']);

    $broadcast = startBroadcast(EmailBroadcastEloquentModel::factory()->to($segment)->create());

    expect(EmailBroadcastRecipientEloquentModel::query()->where('email_broadcast_id', $broadcast->id)->sole()->only(['email', 'first_name', 'company', 'record_type', 'record_id']))->toBe([
        'email' => 'grace@acme.test',
        'first_name' => 'Grace',
        'company' => 'Acme',
        'record_type' => 'contact',
        'record_id' => $grace->id,
    ]);
});

it('is done at once when nobody in the segment can be emailed', function (): void {
    Queue::fake([SendEmailBroadcastBatchJob::class]);
    Date::setTestNow('2026-12-24 09:00:00');
    $segment = SegmentEloquentModel::factory()->create();
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => null]);

    $broadcast = startBroadcast(EmailBroadcastEloquentModel::factory()->to($segment)->scheduled()->create());

    expect($broadcast->status)->toBe('sent')
        ->and($broadcast->finished_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
    Queue::assertNothingPushed();
});

it('goes back to being a draft when its segment is gone', function (): void {
    Queue::fake([SendEmailBroadcastBatchJob::class]);
    $segment = SegmentEloquentModel::factory()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->to($segment)->scheduled()->create();
    $segment->delete();

    $broadcast = startBroadcast($broadcast);

    expect($broadcast->only(['status', 'scheduled_at', 'segment_id']))->toBe(['status' => 'draft', 'scheduled_at' => null, 'segment_id' => null]);
    Queue::assertNothingPushed();
});

it('does not begin a broadcast that has begun, or one of a suspended team', function (): void {
    Queue::fake([SendEmailBroadcastBatchJob::class]);
    $segment = SegmentEloquentModel::factory()->create();
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'ada@acme.test']);
    $sent = EmailBroadcastEloquentModel::factory()->to($segment)->sent()->create();
    $suspended = EmailBroadcastEloquentModel::factory()->to($segment)->scheduled()->create();

    expect(startBroadcast($sent)->status)->toBe('sent');

    TeamEloquentModel::query()->whereKey($segment->team_id)->update(['suspended_at' => now()]);

    expect(startBroadcast($suspended)->status)->toBe('scheduled')
        ->and(EmailBroadcastRecipientEloquentModel::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('leaves a scheduled broadcast waiting while the team has no postal address', function (): void {
    Queue::fake([SendEmailBroadcastBatchJob::class]);
    $segment = SegmentEloquentModel::factory()->create();
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'ada@acme.test']);
    $scheduled = EmailBroadcastEloquentModel::factory()->to($segment)->scheduled()->create();
    TeamEloquentModel::query()->whereKey($segment->team_id)->update(['billing_address' => null]);

    expect(startBroadcast($scheduled)->status)->toBe('scheduled')
        ->and(EmailBroadcastRecipientEloquentModel::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});
