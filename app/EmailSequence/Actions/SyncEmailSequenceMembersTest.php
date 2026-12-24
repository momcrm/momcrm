<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailSequence\Actions\FindEmailSequence;
use App\EmailSequence\Actions\SyncEmailSequenceMembers;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\Actions\FindSegment;
use App\Segment\SegmentEloquentModel;
use Illuminate\Support\Facades\Date;

/**
 * Looks at the sequence's segment, as a run of the sequence does.
 */
function lookAtSegment(EmailSequenceEloquentModel $sequence): void
{
    SyncEmailSequenceMembers::forSequence(
        FindEmailSequence::byId($sequence->id),
        FindSegment::byIdForTeam($sequence->segment_id, $sequence->team_id),
    );
}

it('starts everyone in the segment who can be emailed, an address once', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $segment = SegmentEloquentModel::factory()->create();
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->active()->create();
    EmailSequenceStepEloquentModel::factory()->of($sequence, 0, 90)->create();
    $ada = LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'Ada@Acme.test', 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'organization' => 'Acme']);
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'ada@acme.test ']);
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'gone@acme.test']);
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => null]);
    LeadEloquentModel::factory()->create(['email' => 'other-team@acme.test']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $segment->team_id, 'email' => 'gone@acme.test']);

    lookAtSegment($sequence);

    $member = EmailSequenceMemberEloquentModel::query()->sole();

    expect($member->only(['email_sequence_id', 'team_id', 'email', 'first_name', 'last_name', 'company', 'record_type', 'status', 'stop_reason', 'position']))->toBe([
        'email_sequence_id' => $sequence->id,
        'team_id' => $segment->team_id,
        'email' => 'ada@acme.test',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'company' => 'Acme',
        'record_type' => 'lead',
        'status' => 'active',
        'stop_reason' => null,
        'position' => 0,
    ])
        ->and($member->record_id)->toBeIn([$ada->id, LeadEloquentModel::query()->withoutGlobalScopes()->where('email', 'ada@acme.test ')->value('id')])
        // The first email waits as long as the first step says.
        ->and($member->next_send_at?->toDateTimeString())->toBe('2026-12-24 10:30:00')
        ->and($sequence->refresh()->checked_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
});

it('starts the contacts of a segment of contacts, with their company', function (): void {
    $segment = SegmentEloquentModel::factory()->ofContacts()->create();
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->active()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $segment->team_id, 'name' => 'Acme Pty Ltd']);
    ContactEloquentModel::factory()->create(['team_id' => $segment->team_id, 'customer_id' => $customer->id, 'email' => 'kim@acme.test']);

    lookAtSegment($sequence);

    expect(EmailSequenceMemberEloquentModel::query()->sole()->only(['email', 'company', 'record_type']))->toBe(['email' => 'kim@acme.test', 'company' => 'Acme Pty Ltd', 'record_type' => 'contact']);
});

it('leaves people already going through it where they are', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $segment = SegmentEloquentModel::factory()->create();
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->active()->create();
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'ada@acme.test', 'first_name' => 'Changed']);
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'ada@acme.test', 'first_name' => 'Ada', 'position' => 2, 'next_send_at' => '2026-12-26 09:00:00', 'seen_at' => '2026-12-23 09:00:00']);

    lookAtSegment($sequence);
    lookAtSegment($sequence);

    expect(EmailSequenceMemberEloquentModel::query()->count())->toBe(1)
        ->and($member->refresh()->only(['first_name', 'status', 'position']))->toBe(['first_name' => 'Ada', 'status' => 'active', 'position' => 2])
        ->and($member->next_send_at?->toDateTimeString())->toBe('2026-12-26 09:00:00')
        ->and($member->seen_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
});

it('stops people who are no longer in the segment or can no longer be emailed', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $segment = SegmentEloquentModel::factory()->create();
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->active()->create();
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'stays@acme.test']);
    LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => 'unsubscribed@acme.test']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $segment->team_id, 'email' => 'unsubscribed@acme.test']);
    $stays = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'stays@acme.test']);
    $left = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'left@acme.test', 'next_send_at' => '2026-12-26 09:00:00']);
    $unsubscribed = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'unsubscribed@acme.test']);
    $finished = EmailSequenceMemberEloquentModel::factory()->of($sequence)->finished()->create(['email' => 'finished@acme.test']);
    $elsewhere = EmailSequenceMemberEloquentModel::factory()->create(['email' => 'left@acme.test']);

    lookAtSegment($sequence);

    expect($stays->refresh()->status)->toBe('active')
        ->and($left->refresh()->only(['status', 'stop_reason']))->toBe(['status' => 'stopped', 'stop_reason' => 'left'])
        ->and($left->finished_at?->toDateTimeString())->toBe('2026-12-24 09:00:00')
        // Kept, for if they come back.
        ->and($left->next_send_at?->toDateTimeString())->toBe('2026-12-26 09:00:00')
        ->and($unsubscribed->refresh()->only(['status', 'stop_reason']))->toBe(['status' => 'stopped', 'stop_reason' => 'left'])
        ->and($finished->refresh()->only(['status', 'stop_reason']))->toBe(['status' => 'finished', 'stop_reason' => null])
        ->and($elsewhere->refresh()->status)->toBe('active');
});

it('lets people who come back carry on from where they were, but not those taken out', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $segment = SegmentEloquentModel::factory()->create();
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->active()->create();

    foreach (['left', 'unsubscribed', 'removed'] as $who) {
        LeadEloquentModel::factory()->create(['team_id' => $segment->team_id, 'email' => "{$who}@acme.test"]);
    }

    $left = EmailSequenceMemberEloquentModel::factory()->of($sequence)->stopped()->create(['email' => 'left@acme.test', 'position' => 1, 'next_send_at' => '2026-12-26 09:00:00']);
    $unsubscribed = EmailSequenceMemberEloquentModel::factory()->of($sequence)->stopped(EmailSequenceStopReasonEnum::Unsubscribed)->create(['email' => 'unsubscribed@acme.test', 'position' => 2]);
    $removed = EmailSequenceMemberEloquentModel::factory()->of($sequence)->stopped(EmailSequenceStopReasonEnum::Removed)->create(['email' => 'removed@acme.test']);

    lookAtSegment($sequence);

    expect($left->refresh()->only(['status', 'stop_reason', 'finished_at', 'position']))->toBe(['status' => 'active', 'stop_reason' => null, 'finished_at' => null, 'position' => 1])
        ->and($left->next_send_at?->toDateTimeString())->toBe('2026-12-26 09:00:00')
        ->and($unsubscribed->refresh()->only(['status', 'position']))->toBe(['status' => 'active', 'position' => 2])
        ->and($removed->refresh()->only(['status', 'stop_reason']))->toBe(['status' => 'stopped', 'stop_reason' => 'removed'])
        ->and(EmailSequenceMemberEloquentModel::query()->count())->toBe(3);
});
