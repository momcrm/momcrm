<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Task\Notifications\TaskAssignedNotification;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('adds a task to a lead, to do at medium priority unless said otherwise', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->from(route('leads.show', $lead->id))
        ->post(route('leads.tasks.store', $lead->id), ['title' => 'Send the proposal', 'description' => ' ', 'due_on' => '2027-01-15', 'assignee_id' => $user->id])
        ->assertRedirect(route('leads.show', $lead->id))
        ->assertSessionHasNoErrors();

    expect(TaskEloquentModel::query()->sole()->only(['team_id', 'subject_type', 'subject_id', 'title', 'description', 'status', 'priority', 'due_on', 'assignee_id', 'created_by_id', 'completed_at']))->toEqual([
        'team_id' => $user->current_team_id,
        'subject_type' => 'lead',
        'subject_id' => $lead->id,
        'title' => 'Send the proposal',
        'description' => null,
        'status' => 'todo',
        'priority' => 'medium',
        'due_on' => '2027-01-15',
        'assignee_id' => $user->id,
        'created_by_id' => $user->id,
        'completed_at' => null,
    ]);
    Notification::assertNothingSent();
});

it('tells a teammate they were given the new task, linking to the lead', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teammate = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Ada', 'last_name' => 'Byrne']);

    actingAs($user)
        ->post(route('leads.tasks.store', $lead->id), ['title' => 'Call back', 'assignee_id' => $teammate->id])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($teammate, TaskAssignedNotification::class, function (TaskAssignedNotification $notification) use ($teammate, $lead): bool {
        $payload = $notification->toArray($teammate);

        return $payload['subject_type'] === 'lead'
            && $payload['subject_id'] === $lead->id
            && $payload['title'] === 'Ada Byrne'
            && $payload['excerpt'] === 'Call back';
    });
});

it('marks a task added already done as done now', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->post(route('leads.tasks.store', $lead->id), ['title' => 'Sent the brochure', 'status' => 'done'])->assertSessionHasNoErrors();

    expect(TaskEloquentModel::query()->sole()->completed_at)->not->toBeNull();
});

it("checks the task's fields", function (array $sent, string $field, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $sent = array_map(fn (mixed $value): mixed => $value === 'outsider' ? UserEloquentModel::factory()->withPersonalTeam()->create()->id : $value, $sent);

    actingAs($user)
        ->post(route('leads.tasks.store', $lead->id), $sent)
        ->assertSessionHasErrors([$field => $message]);

    expect(TaskEloquentModel::query()->count())->toBe(0);
})->with([
    'no title' => [['title' => ' '], 'title', 'Say what is to be done.'],
    'someone outside the team' => [['title' => 'Call', 'assignee_id' => 'outsider'], 'assignee_id', 'Choose someone in your team.'],
    'an unknown status' => [['title' => 'Call', 'status' => 'someday'], 'status', 'The selected status is invalid.'],
    'an unknown priority' => [['title' => 'Call', 'priority' => 'urgent'], 'priority', 'The selected priority is invalid.'],
    'a day that is not one' => [['title' => 'Call', 'due_on' => 'soon'], 'due_on', 'The due on field must be a valid date.'],
]);

it('needs the right to change the lead', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['update']]);

    actingAs($member)->post(route('leads.tasks.store', $lead->id), ['title' => 'Call'])->assertForbidden();

    expect(TaskEloquentModel::query()->count())->toBe(0);
});

it("returns not found for another team's lead", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create();

    actingAs($user)->post(route('leads.tasks.store', $lead->id), ['title' => 'Call'])->assertNotFound();
});

it('asks a guest to log in', function (): void {
    $lead = LeadEloquentModel::factory()->create();

    post(route('leads.tasks.store', $lead->id), ['title' => 'Call'])->assertRedirect(route('login'));
});
