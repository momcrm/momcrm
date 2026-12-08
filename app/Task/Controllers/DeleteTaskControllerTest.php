<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Deal\DealEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('deletes a task', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $task = TaskEloquentModel::factory()->forDeal($deal)->create();
    $kept = TaskEloquentModel::factory()->forDeal($deal)->create();

    actingAs($user)->delete(route('tasks.destroy', $task->id))->assertRedirect();

    expect(TaskEloquentModel::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('needs the right to change the deal the task is for', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $task = TaskEloquentModel::factory()->forDeal($deal)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['update']]);

    actingAs($member)->delete(route('tasks.destroy', $task->id))->assertForbidden();

    expect($task->fresh())->not->toBeNull();
});

it("returns not found for another team's task", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $task = TaskEloquentModel::factory()->create();

    actingAs($user)->delete(route('tasks.destroy', $task->id))->assertNotFound();

    expect($task->fresh())->not->toBeNull();
});

it('asks a guest to log in', function (): void {
    $task = TaskEloquentModel::factory()->create();

    delete(route('tasks.destroy', $task->id))->assertRedirect(route('login'));
});
