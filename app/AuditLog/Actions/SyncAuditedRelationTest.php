<?php

declare(strict_types=1);

use App\AuditLog\Actions\SyncAuditedRelation;
use App\Group\GroupEloquentModel;
use App\User\UserEloquentModel;

it('adds links without taking the others away, and records both sides', function (): void {
    $group = GroupEloquentModel::factory()->create();
    [$lead, $member] = UserEloquentModel::factory()->count(2)->create()->all();
    $group->members()->attach($lead->id, ['role' => 'lead']);

    SyncAuditedRelation::adding($group->members(), [$member->id => ['role' => 'member']], 'members', 'role');

    $row = auditedEvents($group, 'updated')->sole();

    expect($group->members()->count())->toBe(2)
        ->and($row->old_values)->toEqual(['members' => [$lead->id => 'lead']])
        ->and($row->new_values)->toEqual(['members' => [$lead->id => 'lead', $member->id => 'member']])
        ->and($row->team_id)->toBe($group->team_id);
});

it('records a changed link attribute, such as a member made lead', function (): void {
    $group = GroupEloquentModel::factory()->create();
    $user = UserEloquentModel::factory()->create();
    $group->members()->attach($user->id, ['role' => 'member']);

    SyncAuditedRelation::to($group->members(), [$user->id => ['role' => 'lead']], 'members', 'role');

    expect(auditedEvents($group, 'updated')->sole()->new_values)->toEqual(['members' => [$user->id => 'lead']]);
});

it('records nothing when the links stay as they were', function (): void {
    $group = GroupEloquentModel::factory()->create();
    $user = UserEloquentModel::factory()->create();
    $group->members()->attach($user->id, ['role' => 'member']);

    SyncAuditedRelation::to($group->members(), [$user->id => ['role' => 'member']], 'members', 'role');
    SyncAuditedRelation::removing($group->members(), [UserEloquentModel::factory()->create()->id], 'members', 'role');

    expect(auditedEvents($group, 'updated'))->toBeEmpty();
});
