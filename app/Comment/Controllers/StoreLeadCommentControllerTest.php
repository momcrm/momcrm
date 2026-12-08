<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Comment\CommentEloquentModel;
use App\Comment\Notifications\MentionedInLeadCommentNotification;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;

it('adds a comment to a lead and records it, telling whoever is mentioned but not the author', function (): void {
    Notification::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $teammate = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'first_name' => 'Ada', 'last_name' => 'Byrne']);

    actingAs($owner)
        ->post(route('leads.comments.store', $lead), ['body' => ' Call back Friday ', 'mentions' => [$teammate->id, $owner->id]])
        ->assertSessionHasNoErrors();

    expect(CommentEloquentModel::query()->withoutGlobalScopes()->sole())
        ->lead_id->toBe($lead->id)
        ->ticket_id->toBeNull()
        ->team_id->toBe($owner->current_team_id)
        ->user_id->toBe($owner->id)
        ->body->toBe('Call back Friday')
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadCommented->value)->sole())
        ->subject_type->toBe('lead')
        ->subject_id->toBe($lead->id)
        ->details->toEqual(['name' => 'Ada Byrne']);

    Notification::assertSentTo($teammate, MentionedInLeadCommentNotification::class, fn (MentionedInLeadCommentNotification $notification): bool => $notification->toArray($teammate) === [
        'kind' => 'mention',
        'team_id' => $owner->current_team_id,
        'actor_id' => $owner->id,
        'actor_name' => $owner->name,
        'subject_type' => 'lead',
        'subject_id' => $lead->id,
        'number' => 0,
        'title' => 'Ada Byrne',
        'project_name' => 'Leads',
        'message' => 'mentioned you',
        'excerpt' => 'Call back Friday',
    ]);
    Notification::assertNotSentTo($owner, MentionedInLeadCommentNotification::class);
});

it('rejects an empty comment and mentions outside the team', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->post(route('leads.comments.store', $lead), ['body' => '  ', 'mentions' => [UserEloquentModel::factory()->create()->id]])
        ->assertSessionHasErrors(['body' => 'Write a comment first.', 'mentions.0' => 'You can only mention people in your team.']);
});

it('finds no lead to comment on in another team', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $foreign = LeadEloquentModel::factory()->create();

    actingAs($owner)->post(route('leads.comments.store', $foreign), ['body' => 'Hi'])->assertNotFound();

    expect(CommentEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
