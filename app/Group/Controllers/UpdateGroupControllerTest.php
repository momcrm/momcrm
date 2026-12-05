<?php

declare(strict_types=1);

use App\Group\GroupEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('renames a group and replaces its members', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $group = GroupEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Support']);

    actingAs($user)
        ->put(route('groups.update', $group->id), ['name' => 'Service desk', 'hue' => 240, 'member_ids' => [$user->id]])
        ->assertSessionHasNoErrors();

    expect($group->fresh())->name->toBe('Service desk')->hue->toBe(240)
        ->and($group->members()->pluck('users.id')->all())->toBe([$user->id]);
});

it("returns not found for another team's group", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->put(route('groups.update', GroupEloquentModel::factory()->create()->id), ['name' => 'X', 'hue' => 240])
        ->assertNotFound();
});

it('removes every member when none are picked', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $group = GroupEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Support']);
    $group->members()->attach($user->id, ['role' => 'member']);

    actingAs($user)
        ->put(route('groups.update', $group->id), ['name' => 'Support', 'hue' => 180, 'members_sent' => '1'])
        ->assertSessionHasNoErrors();

    expect($group->members()->count())->toBe(0);
});

it('lets a member rename a group but not change its members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $group = GroupEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Support', 'hue' => 240]);
    $group->members()->attach($owner->id, ['role' => 'lead']);

    actingAs($member)
        ->put(route('groups.update', $group->id), ['name' => 'Service desk', 'hue' => 240, 'lead_id' => $owner->id, 'member_ids' => [$owner->id], 'members_sent' => '1'])
        ->assertSessionHasNoErrors();
    actingAs($member)
        ->put(route('groups.update', $group->id), ['name' => 'Service desk', 'hue' => 240, 'lead_id' => $owner->id, 'member_ids' => [$owner->id, $member->id], 'members_sent' => '1'])
        ->assertForbidden();

    expect($group->fresh()->name)->toBe('Service desk')
        ->and($group->members()->pluck('users.id')->all())->toBe([$owner->id]);
});

it('records the change of members in the audit log', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $group = GroupEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Support']);

    actingAs($user)
        ->put(route('groups.update', $group->id), ['name' => 'Support', 'hue' => $group->hue, 'lead_id' => $user->id, 'member_ids' => [$user->id]])
        ->assertSessionHasNoErrors();

    $row = auditedEvents($group, 'updated')->last();

    expect($row->old_values)->toEqual(['members' => []])
        ->and($row->new_values)->toEqual(['members' => [$user->id => 'lead']])
        ->and($row->team_id)->toBe($user->current_team_id)
        ->and($row->user_id)->toBe($user->id);
});
