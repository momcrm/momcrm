<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequence\Jobs\RunEmailSequenceJob;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

/**
 * A draft of the user's team with a segment and one email: fit to turn on.
 */
function readyToTurnOn(UserEloquentModel $user): EmailSequenceEloquentModel
{
    $sequence = EmailSequenceEloquentModel::factory()->to(SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]))->create();
    EmailSequenceStepEloquentModel::factory()->of($sequence)->create();

    return $sequence;
}

it('turns a sequence on and queues its first run', function (): void {
    Queue::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = readyToTurnOn($user);

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->post(route('sequences.activate', $sequence))
        ->assertRedirect(route('sequences.show', $sequence))
        ->assertSessionHasNoErrors();

    expect($sequence->refresh()->status)->toBe('active')
        ->and($sequence->started_at)->not->toBeNull();

    Queue::assertPushed(RunEmailSequenceJob::class, fn (RunEmailSequenceJob $job): bool => $job->sequenceId === $sequence->id);
});

it('does not turn on a sequence that is not ready', function (Closure $sequence, string $field, string $message): void {
    Queue::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = $sequence($user);

    actingAs($user)->post(route('sequences.activate', $sequence))->assertSessionHasErrors([$field => $message]);

    expect($sequence->refresh()->status)->toBe('draft');

    Queue::assertNothingPushed();
})->with([
    'no segment' => [function (UserEloquentModel $user) {
        $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
        EmailSequenceStepEloquentModel::factory()->of($sequence)->create();

        return $sequence;
    }, 'segment_id', 'Pick the segment whose people go through it.'],
    'no emails' => [fn (UserEloquentModel $user) => EmailSequenceEloquentModel::factory()->to(SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]))->create(), 'sequence', 'Add at least one email first.'],
]);

it('turns nothing on when marketing emails are turned off', function (): void {
    Queue::fake();
    config(['marketing.broadcasts.enabled' => false]);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = readyToTurnOn($user);

    actingAs($user)
        ->post(route('sequences.activate', $sequence))
        ->assertSessionHasErrors(['sequence' => 'Marketing emails are turned off on this installation.']);

    expect($sequence->refresh()->status)->toBe('draft');
});

it('is for owners and admins', function (): void {
    Queue::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = readyToTurnOn($owner);

    actingAs($member)->post(route('sequences.activate', $sequence))->assertForbidden();

    expect($sequence->refresh()->status)->toBe('draft');
});

it("does not turn on another team's sequence", function (): void {
    Queue::fake();
    $sequence = readyToTurnOn(UserEloquentModel::factory()->withPersonalTeam()->create());

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())->post(route('sequences.activate', $sequence))->assertNotFound();

    expect($sequence->refresh()->status)->toBe('draft');
});

it('requires authentication', function (): void {
    post(route('sequences.activate', EmailSequenceEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
