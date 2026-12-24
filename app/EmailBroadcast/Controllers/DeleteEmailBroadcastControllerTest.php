<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('deletes a broadcast with the record of who it went to', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->sent()->create(['team_id' => $user->current_team_id]);
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create();
    $kept = EmailBroadcastRecipientEloquentModel::factory()->create();

    actingAs($user)->delete(route('broadcasts.destroy', $broadcast))->assertRedirect(route('broadcasts.index'));

    expect(EmailBroadcastEloquentModel::query()->withoutGlobalScopes()->whereKey($broadcast->id)->exists())->toBeFalse()
        ->and(EmailBroadcastRecipientEloquentModel::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('leaves a broadcast that is going out', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->sending()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->delete(route('broadcasts.destroy', $broadcast))
        ->assertSessionHasErrors(['broadcast' => 'This broadcast is going out. Cancel it before deleting it.']);

    expect($broadcast->fresh())->not->toBeNull();
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->delete(route('broadcasts.destroy', $broadcast))->assertForbidden();

    expect($broadcast->fresh())->not->toBeNull();
});

it("does not delete another team's broadcast", function (): void {
    $broadcast = EmailBroadcastEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())->delete(route('broadcasts.destroy', $broadcast))->assertNotFound();

    expect($broadcast->fresh())->not->toBeNull();
});

it('requires authentication', function (): void {
    delete(route('broadcasts.destroy', EmailBroadcastEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
