<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Task\Notifications\TaskAssignedNotification;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

it("changes a task's fields", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $task = TaskEloquentModel::factory()->forLead($lead)->create(['title' => 'Call']);

    actingAs($user)
        ->patch(route('tasks.patch', $task->id), ['title' => 'Call back', 'description' => 'About pricing', 'status' => 'in_progress', 'priority' => 'low', 'due_on' => '2027-02-01'])
        ->assertSessionHasNoErrors();

    expect($task->fresh()->only(['title', 'description', 'status', 'priority', 'due_on', 'subject_id']))->toEqual([
        'title' => 'Call back',
        'description' => 'About pricing',
        'status' => 'in_progress',
        'priority' => 'low',
        'due_on' => '2027-02-01',
        'subject_id' => $lead->id,
    ]);
});

it('marks when a task was done, keeps it while it stays done and clears it when it is opened again', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $task = TaskEloquentModel::factory()->forDeal($deal)->create(['title' => 'Call']);

    $this->travelTo(now()->subHour());
    actingAs($user)->patch(route('tasks.patch', $task->id), ['status' => 'done'])->assertSessionHasNoErrors();
    $this->travelBack();
    $doneAt = $task->fresh()->completed_at;

    actingAs($user)->patch(route('tasks.patch', $task->id), ['title' => 'Called'])->assertSessionHasNoErrors();

    expect($doneAt)->not->toBeNull()
        ->and($task->fresh()->completed_at->equalTo($doneAt))->toBeTrue()
        ->and($task->fresh()->title)->toBe('Called');

    actingAs($user)->patch(route('tasks.patch', $task->id), ['status' => 'todo'])->assertSessionHasNoErrors();

    expect($task->fresh()->completed_at)->toBeNull();
});

it('tells someone newly given the task, but not whoever gave it to themselves', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teammate = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $task = TaskEloquentModel::factory()->forLead($lead)->create();

    actingAs($user)->patch(route('tasks.patch', $task->id), ['assignee_id' => $user->id]);
    Notification::assertNothingSent();

    actingAs($user)->patch(route('tasks.patch', $task->id), ['assignee_id' => $teammate->id]);
    actingAs($user)->patch(route('tasks.patch', $task->id), ['title' => 'Still theirs']);

    Notification::assertSentToTimes($teammate, TaskAssignedNotification::class, 1);
});

it('needs the right to change the lead or deal the task is for', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $task = TaskEloquentModel::factory()->forLead($lead)->create(['title' => 'Call']);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['update']]);

    actingAs($member)->patch(route('tasks.patch', $task->id), ['title' => 'Mine now'])->assertForbidden();

    expect($task->fresh()->title)->toBe('Call');
});

it("returns not found for another team's task", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $task = TaskEloquentModel::factory()->create(['title' => 'Call']);

    actingAs($user)->patch(route('tasks.patch', $task->id), ['title' => 'Mine now'])->assertNotFound();

    expect($task->fresh()->title)->toBe('Call');
});

it('asks a guest to log in', function (): void {
    $task = TaskEloquentModel::factory()->create();

    patch(route('tasks.patch', $task->id), ['status' => 'done'])->assertRedirect(route('login'));
});
