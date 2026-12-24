<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Date;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('takes someone out of a sequence for good', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['position' => 1]);
    $other = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->delete(route('sequences.members.destroy', [$sequence, $member]))
        ->assertRedirect(route('sequences.show', $sequence));

    expect($member->refresh()->only(['status', 'stop_reason', 'position']))->toBe(['status' => 'stopped', 'stop_reason' => 'removed', 'position' => 1])
        ->and($member->finished_at?->toDateTimeString())->toBe('2026-12-24 09:00:00')
        ->and($other->refresh()->status)->toBe('active');
});

it('leaves someone who has finished as they are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->finished()->create();

    actingAs($user)->delete(route('sequences.members.destroy', [$sequence, $member]))->assertRedirect();

    expect($member->refresh()->only(['status', 'stop_reason']))->toBe(['status' => 'finished', 'stop_reason' => null]);
});

it('does not take someone out by way of a sequence they are not in', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    $elsewhere = EmailSequenceMemberEloquentModel::factory()->create();

    actingAs($user)->delete(route('sequences.members.destroy', [$sequence, $elsewhere]))->assertNotFound();

    expect($elsewhere->refresh()->status)->toBe('active');
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamMember = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $owner->current_team_id]);
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();

    actingAs($teamMember)->delete(route('sequences.members.destroy', [$sequence, $member]))->assertForbidden();

    expect($member->refresh()->status)->toBe('active');
});

it('requires authentication', function (): void {
    $member = EmailSequenceMemberEloquentModel::factory()->create();

    delete(route('sequences.members.destroy', [$member->email_sequence_id, $member]))->assertRedirect(route('login'));
});
