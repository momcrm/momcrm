<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Jobs\SendEmailBroadcastBatchJob;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

/**
 * A draft of the user's team that is ready to go to a segment of one lead.
 */
function readyToSend(UserEloquentModel $user, array $attributes = []): EmailBroadcastEloquentModel
{
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['billing_address' => '1 High St, Perth WA']);
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Newsletter']);
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@acme.test']);

    return EmailBroadcastEloquentModel::factory()->to($segment)->create($attributes);
}

it('starts sending a draft to its segment', function (): void {
    Queue::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = readyToSend($user);

    actingAs($user)
        ->from(route('broadcasts.show', $broadcast))
        ->post(route('broadcasts.send', $broadcast), ['consent' => true])
        ->assertRedirect(route('broadcasts.show', $broadcast))
        ->assertSessionHasNoErrors();

    expect($broadcast->refresh()->only(['status', 'segment_name']))->toBe(['status' => 'sending', 'segment_name' => 'Newsletter'])
        ->and(EmailBroadcastRecipientEloquentModel::query()->where('email_broadcast_id', $broadcast->id)->pluck('email')->all())->toBe(['ada@acme.test']);

    Queue::assertPushed(SendEmailBroadcastBatchJob::class, fn (SendEmailBroadcastBatchJob $job): bool => $job->broadcastId === $broadcast->id);
});

it('schedules a draft for a time to come', function (): void {
    Queue::fake();
    Date::setTestNow('2026-12-24 09:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = readyToSend($user);

    actingAs($user)
        ->post(route('broadcasts.send', $broadcast), ['consent' => true, 'scheduled_at' => '2026-12-25T08:30:00+08:00'])
        ->assertSessionHasNoErrors();

    $broadcast->refresh();

    expect($broadcast->status)->toBe('scheduled')
        ->and($broadcast->scheduled_at?->toIso8601String())->toBe('2026-12-25T00:30:00+00:00')
        ->and(EmailBroadcastRecipientEloquentModel::query()->count())->toBe(0);

    Queue::assertNothingPushed();
});

it('schedules a broadcast for a segment nobody can be emailed in yet', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['billing_address' => '1 High St, Perth WA']);
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $broadcast = EmailBroadcastEloquentModel::factory()->to($segment)->create();

    actingAs($user)
        ->post(route('broadcasts.send', $broadcast), ['consent' => true, 'scheduled_at' => now()->addDay()->toIso8601String()])
        ->assertSessionHasNoErrors();

    expect($broadcast->refresh()->status)->toBe('scheduled');
});

it('refuses a time that has passed', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = readyToSend($user);

    actingAs($user)
        ->post(route('broadcasts.send', $broadcast), ['consent' => true, 'scheduled_at' => now()->subMinute()->toIso8601String()])
        ->assertSessionHasErrors(['scheduled_at' => 'Pick a time that is still to come.']);

    expect($broadcast->refresh()->status)->toBe('draft');
});

it('does not send a broadcast that is not ready', function (Closure $broadcast, string $field, string $message): void {
    Queue::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = $broadcast($user);

    actingAs($user)
        ->post(route('broadcasts.send', $broadcast), ['consent' => true])
        ->assertSessionHasErrors([$field => $message]);

    expect($broadcast->refresh()->status)->not->toBe('sending');

    Queue::assertNothingPushed();
})->with([
    'no subject' => [fn (UserEloquentModel $user) => readyToSend($user, ['subject' => null]), 'subject', 'Give the email a subject.'],
    'no body' => [fn (UserEloquentModel $user) => readyToSend($user, ['body' => ' ']), 'body', 'Write the email first.'],
    'no segment' => [fn (UserEloquentModel $user) => EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id]), 'segment_id', 'Pick the segment it goes to.'],
    'nobody to email' => [function (UserEloquentModel $user) {
        $broadcast = readyToSend($user);
        EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $user->current_team_id, 'email' => 'ada@acme.test']);

        return $broadcast;
    }, 'segment_id', 'Nobody in this segment can be sent marketing emails.'],
    'already sent' => [fn (UserEloquentModel $user) => EmailBroadcastEloquentModel::factory()->sent()->create(['team_id' => $user->current_team_id]), 'broadcast', 'Only a draft can be sent.'],
]);

it('is not sent or scheduled until its segment is said to have agreed', function (array $data): void {
    Queue::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = readyToSend($user);

    actingAs($user)
        ->post(route('broadcasts.send', $broadcast), $data)
        ->assertSessionHasErrors(['consent' => 'Confirm that everyone in the segment agreed to get marketing emails from you.']);

    expect($broadcast->refresh()->status)->toBe('draft');
    Queue::assertNothingPushed();
})->with([
    'nothing said' => [[]],
    'not agreed' => [['consent' => false]],
    'scheduled' => [['scheduled_at' => '2099-01-01T00:00:00Z']],
]);

it('is not sent or scheduled while the team has no postal address', function (array $data): void {
    Queue::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = readyToSend($user);
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['billing_address' => null]);

    actingAs($user)
        ->post(route('broadcasts.send', $broadcast), ['consent' => true, ...$data])
        ->assertSessionHasErrors(['broadcast' => 'Add your postal address in Settings → Billing first. Every marketing email has to show it.']);

    expect($broadcast->refresh()->status)->toBe('draft');
    Queue::assertNothingPushed();
})->with([
    'now' => [[]],
    'scheduled' => [['scheduled_at' => '2099-01-01T00:00:00Z']],
]);

it('sends nothing when broadcasts are turned off', function (): void {
    Queue::fake();
    config(['marketing.broadcasts.enabled' => false]);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = readyToSend($user);

    actingAs($user)
        ->post(route('broadcasts.send', $broadcast), ['consent' => true])
        ->assertSessionHasErrors(['broadcast' => 'Broadcasts are turned off on this installation.']);

    expect($broadcast->refresh()->status)->toBe('draft');
});

it('is for owners and admins', function (): void {
    Queue::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $broadcast = readyToSend($owner);

    actingAs($member)->post(route('broadcasts.send', $broadcast), ['consent' => true])->assertForbidden();

    expect($broadcast->refresh()->status)->toBe('draft');
});

it("does not send another team's broadcast", function (): void {
    Queue::fake();
    $broadcast = readyToSend(UserEloquentModel::factory()->withPersonalTeam()->create());

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())->post(route('broadcasts.send', $broadcast), ['consent' => true])->assertNotFound();

    expect($broadcast->refresh()->status)->toBe('draft');
});

it('requires authentication', function (): void {
    post(route('broadcasts.send', EmailBroadcastEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
