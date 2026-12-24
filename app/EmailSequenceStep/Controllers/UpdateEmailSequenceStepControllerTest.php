<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

it('changes what an email says and how long it waits', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence, 1, 60)->create();

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->put(route('sequences.steps.update', [$sequence, $step]), ['delay_minutes' => 1440, 'subject' => 'Changed', 'body' => 'New words'])
        ->assertRedirect(route('sequences.show', $sequence))
        ->assertSessionHasNoErrors();

    expect($step->refresh()->only(['position', 'delay_minutes', 'subject', 'body']))->toBe(['position' => 1, 'delay_minutes' => 1440, 'subject' => 'Changed', 'body' => 'New words']);
});

it('refuses an email with nothing in it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create(['subject' => 'As it was']);

    actingAs($user)
        ->put(route('sequences.steps.update', [$sequence, $step]), ['delay_minutes' => 0, 'subject' => '', 'body' => ''])
        ->assertSessionHasErrors(['subject', 'body']);

    expect($step->refresh()->subject)->toBe('As it was');
});

it('does not change a step by way of a sequence it is not in', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $theirs = EmailSequenceStepEloquentModel::factory()->create(['subject' => 'As it was']);

    actingAs($user)
        ->put(route('sequences.steps.update', [$sequence, $theirs]), ['delay_minutes' => 0, 'subject' => 'Changed', 'body' => 'Hi'])
        ->assertNotFound();

    expect($theirs->refresh()->subject)->toBe('As it was');
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create(['subject' => 'As it was']);

    actingAs($member)->put(route('sequences.steps.update', [$sequence, $step]), ['delay_minutes' => 0, 'subject' => 'Changed', 'body' => 'Hi'])->assertForbidden();

    expect($step->refresh()->subject)->toBe('As it was');
});

it('requires authentication', function (): void {
    $step = EmailSequenceStepEloquentModel::factory()->create();

    put(route('sequences.steps.update', [$step->email_sequence_id, $step]))->assertRedirect(route('login'));
});

it('changes who an email is for', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->create();
    $third = EmailSequenceStepEloquentModel::factory()->of($sequence, 2)->create();
    $data = ['delay_minutes' => 0, 'subject' => 'Hello', 'body' => 'Hi'];

    actingAs($user)->put(route('sequences.steps.update', [$sequence, $second]), [...$data, 'condition' => 'clicked', 'condition_step_id' => $first->id])->assertSessionHasNoErrors();

    expect($second->refresh()->only(['condition', 'condition_step_id', 'condition_score']))->toBe(['condition' => 'clicked', 'condition_step_id' => $first->id, 'condition_score' => null]);

    actingAs($user)->put(route('sequences.steps.update', [$sequence, $second]), [...$data, 'condition' => 'score_below', 'condition_score' => 4])->assertSessionHasNoErrors();

    expect($second->refresh()->only(['condition', 'condition_step_id', 'condition_score']))->toBe(['condition' => 'score_below', 'condition_step_id' => null, 'condition_score' => 4]);

    // Left out, it goes to everyone again.
    actingAs($user)->put(route('sequences.steps.update', [$sequence, $second]), $data)->assertSessionHasNoErrors();

    expect($second->refresh()->only(['condition', 'condition_step_id', 'condition_score']))->toBe(['condition' => null, 'condition_step_id' => null, 'condition_score' => null]);

    // An email cannot depend on itself, or on one that comes after it.
    foreach ([$second, $third] as $notEarlier) {
        actingAs($user)
            ->put(route('sequences.steps.update', [$sequence, $second]), [...$data, 'condition' => 'opened', 'condition_step_id' => $notEarlier->id])
            ->assertSessionHasErrors(['condition_step_id' => 'Pick an email that comes before this one.']);
    }

    expect($second->refresh()->condition)->toBeNull();
});
