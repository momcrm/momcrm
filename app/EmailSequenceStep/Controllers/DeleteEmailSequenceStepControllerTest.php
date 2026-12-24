<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepConditionEnum;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('takes an email out and moves those after it up a place', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->create();
    $third = EmailSequenceStepEloquentModel::factory()->of($sequence, 2)->create();
    $elsewhere = EmailSequenceStepEloquentModel::factory()->create(['position' => 5]);

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->delete(route('sequences.steps.destroy', [$sequence, $second]))
        ->assertRedirect(route('sequences.show', $sequence))
        ->assertSessionHasNoErrors();

    expect($second->fresh())->toBeNull()
        ->and($first->refresh()->position)->toBe(0)
        ->and($third->refresh()->position)->toBe(1)
        ->and($elsewhere->refresh()->position)->toBe(5);
});

it('keeps an email that has gone to someone', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->paused()->create(['team_id' => $user->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create();
    EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->create();
    EmailSequenceSendEloquentModel::factory()->of($step, EmailSequenceMemberEloquentModel::factory()->of($sequence)->create())->create(['status' => 'failed']);

    actingAs($user)
        ->delete(route('sequences.steps.destroy', [$sequence, $step]))
        ->assertSessionHasErrors(['sequence' => 'People have already reached this email, so it stays. You can still change it.']);

    expect($step->fresh())->not->toBeNull();
});

it('keeps the only email of a sequence that is on', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $on = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $only = EmailSequenceStepEloquentModel::factory()->of($on)->create();
    $draft = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $onlyOfDraft = EmailSequenceStepEloquentModel::factory()->of($draft)->create();

    actingAs($user)
        ->delete(route('sequences.steps.destroy', [$on, $only]))
        ->assertSessionHasErrors(['sequence' => 'A sequence that is on needs at least one email. Pause it first.']);
    actingAs($user)->delete(route('sequences.steps.destroy', [$draft, $onlyOfDraft]))->assertSessionHasNoErrors();

    expect($only->fresh())->not->toBeNull()
        ->and($onlyOfDraft->fresh())->toBeNull();
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create();

    actingAs($member)->delete(route('sequences.steps.destroy', [$sequence, $step]))->assertForbidden();

    expect($step->fresh())->not->toBeNull();
});

it("does not take an email out of another team's sequence", function (): void {
    $step = EmailSequenceStepEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->delete(route('sequences.steps.destroy', [$step->email_sequence_id, $step]))
        ->assertNotFound();

    expect($step->fresh())->not->toBeNull();
});

it('requires authentication', function (): void {
    $step = EmailSequenceStepEloquentModel::factory()->create();

    delete(route('sequences.steps.destroy', [$step->email_sequence_id, $step]))->assertRedirect(route('login'));
});

it('keeps an email a later one depends on', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->onlyIf(EmailSequenceStepConditionEnum::Opened, $first)->create();

    actingAs($user)
        ->delete(route('sequences.steps.destroy', [$sequence, $first]))
        ->assertSessionHasErrors(['sequence' => 'A later email is only sent depending on this one. Change that email first.']);

    expect($first->fresh())->not->toBeNull();

    actingAs($user)->delete(route('sequences.steps.destroy', [$sequence, $second]))->assertSessionHasNoErrors();
    actingAs($user)->delete(route('sequences.steps.destroy', [$sequence, $first]))->assertSessionHasNoErrors();

    expect(EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->where('email_sequence_id', $sequence->id)->count())->toBe(0);
});

it('keeps an email someone passed by', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->paused()->create(['team_id' => $user->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create();
    EmailSequenceSendEloquentModel::factory()->of($step, EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['position' => 1]))->create(['status' => 'skipped', 'sent_at' => null]);

    actingAs($user)->delete(route('sequences.steps.destroy', [$sequence, $step]))->assertSessionHasErrors('sequence');

    expect($step->fresh())->not->toBeNull();
});
