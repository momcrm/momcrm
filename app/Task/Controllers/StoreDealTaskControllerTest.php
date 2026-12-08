<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Deal\DealEloquentModel;
use App\Task\Notifications\TaskAssignedNotification;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('adds a task to a deal and tells whoever it is for, linking to the deal', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teammate = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Website']);

    actingAs($user)
        ->post(route('deals.tasks.store', $deal->id), ['title' => 'Send the contract', 'priority' => 'high', 'assignee_id' => $teammate->id])
        ->assertSessionHasNoErrors();

    expect(TaskEloquentModel::query()->sole()->only(['subject_type', 'subject_id', 'title', 'priority', 'assignee_id']))->toEqual([
        'subject_type' => 'deal',
        'subject_id' => $deal->id,
        'title' => 'Send the contract',
        'priority' => 'high',
        'assignee_id' => $teammate->id,
    ]);
    Notification::assertSentTo($teammate, TaskAssignedNotification::class, function (TaskAssignedNotification $notification) use ($teammate, $deal): bool {
        $payload = $notification->toArray($teammate);

        return $payload['subject_type'] === 'deal' && $payload['subject_id'] === $deal->id && $payload['title'] === 'Website';
    });
});

it('needs the right to change the deal', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['update']]);

    actingAs($member)->post(route('deals.tasks.store', $deal->id), ['title' => 'Call'])->assertForbidden();

    expect(TaskEloquentModel::query()->count())->toBe(0);
});

it("returns not found for another team's deal", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create();

    actingAs($user)->post(route('deals.tasks.store', $deal->id), ['title' => 'Call'])->assertNotFound();
});

it('asks a guest to log in', function (): void {
    $deal = DealEloquentModel::factory()->create();

    post(route('deals.tasks.store', $deal->id), ['title' => 'Call'])->assertRedirect(route('login'));
});
