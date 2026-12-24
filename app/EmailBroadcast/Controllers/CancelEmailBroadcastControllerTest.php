<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('makes a scheduled broadcast a draft again', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->scheduled()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->from(route('broadcasts.show', $broadcast))
        ->post(route('broadcasts.cancel', $broadcast))
        ->assertRedirect(route('broadcasts.show', $broadcast));

    expect($broadcast->refresh()->only(['status', 'scheduled_at']))->toBe(['status' => 'draft', 'scheduled_at' => null]);
});

it('stops a broadcast that is going out where it is', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->sending()->create(['team_id' => $user->current_team_id]);
    $sent = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->sent()->create();
    $waiting = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create();

    actingAs($user)->post(route('broadcasts.cancel', $broadcast))->assertRedirect();

    expect($broadcast->refresh()->status)->toBe('cancelled')
        ->and($broadcast->finished_at)->not->toBeNull()
        ->and($sent->refresh()->status)->toBe('sent')
        ->and($waiting->refresh()->only(['status', 'error']))->toBe(['status' => 'skipped', 'error' => 'The broadcast was cancelled before it reached them.']);
});

it('leaves a broadcast that has gone', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->sent()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->post(route('broadcasts.cancel', $broadcast))->assertRedirect();

    expect($broadcast->refresh()->status)->toBe('sent');
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->scheduled()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->post(route('broadcasts.cancel', $broadcast))->assertForbidden();

    expect($broadcast->refresh()->status)->toBe('scheduled');
});

it("does not cancel another team's broadcast", function (): void {
    $broadcast = EmailBroadcastEloquentModel::factory()->scheduled()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())->post(route('broadcasts.cancel', $broadcast))->assertNotFound();

    expect($broadcast->refresh()->status)->toBe('scheduled');
});

it('requires authentication', function (): void {
    post(route('broadcasts.cancel', EmailBroadcastEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
