<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('pauses a sequence that is on and leaves everyone where they are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['position' => 1]);

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->post(route('sequences.pause', $sequence))
        ->assertRedirect(route('sequences.show', $sequence));

    expect($sequence->refresh()->status)->toBe('paused')
        ->and($member->refresh()->only(['status', 'position']))->toBe(['status' => 'active', 'position' => 1]);
});

it('leaves a draft a draft', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->post(route('sequences.pause', $sequence))->assertRedirect();

    expect($sequence->refresh()->status)->toBe('draft');
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->post(route('sequences.pause', $sequence))->assertForbidden();

    expect($sequence->refresh()->status)->toBe('active');
});

it("does not pause another team's sequence", function (): void {
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())->post(route('sequences.pause', $sequence))->assertNotFound();

    expect($sequence->refresh()->status)->toBe('active');
});

it('requires authentication', function (): void {
    post(route('sequences.pause', EmailSequenceEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
