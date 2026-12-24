<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('deletes a sequence with its emails and the record of who went through it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->paused()->create(['team_id' => $user->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();
    EmailSequenceSendEloquentModel::factory()->of($step, $member)->create();
    $kept = EmailSequenceMemberEloquentModel::factory()->create();

    actingAs($user)->delete(route('sequences.destroy', $sequence))->assertRedirect(route('sequences.index'));

    expect(EmailSequenceEloquentModel::query()->withoutGlobalScopes()->whereKey($sequence->id)->exists())->toBeFalse()
        ->and(EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0)
        ->and(EmailSequenceSendEloquentModel::query()->count())->toBe(0)
        ->and(EmailSequenceMemberEloquentModel::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('leaves a sequence that is on', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->delete(route('sequences.destroy', $sequence))
        ->assertSessionHasErrors(['sequence' => 'This sequence is on. Pause it before deleting it.']);

    expect($sequence->fresh())->not->toBeNull();
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->delete(route('sequences.destroy', $sequence))->assertForbidden();

    expect($sequence->fresh())->not->toBeNull();
});

it("does not delete another team's sequence", function (): void {
    $sequence = EmailSequenceEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())->delete(route('sequences.destroy', $sequence))->assertNotFound();

    expect($sequence->fresh())->not->toBeNull();
});

it('requires authentication', function (): void {
    delete(route('sequences.destroy', EmailSequenceEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
