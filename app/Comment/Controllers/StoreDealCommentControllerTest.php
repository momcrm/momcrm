<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Comment\CommentEloquentModel;
use App\Comment\Notifications\MentionedInDealCommentNotification;
use App\Deal\DealEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;

it('adds a comment to a deal and records it, telling whoever is mentioned but not the author', function (): void {
    Notification::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $teammate = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Northwind website']);

    actingAs($owner)
        ->post(route('deals.comments.store', $deal), ['body' => ' Call back Friday ', 'mentions' => [$teammate->id, $owner->id]])
        ->assertSessionHasNoErrors();

    expect(CommentEloquentModel::query()->withoutGlobalScopes()->sole())
        ->deal_id->toBe($deal->id)
        ->ticket_id->toBeNull()
        ->team_id->toBe($owner->current_team_id)
        ->user_id->toBe($owner->id)
        ->body->toBe('Call back Friday')
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealCommented->value)->sole())
        ->subject_type->toBe('deal')
        ->subject_id->toBe($deal->id)
        ->details->toEqual(['name' => 'Northwind website']);

    Notification::assertSentTo($teammate, MentionedInDealCommentNotification::class, fn (MentionedInDealCommentNotification $notification): bool => $notification->toArray($teammate) === [
        'kind' => 'mention',
        'team_id' => $owner->current_team_id,
        'actor_id' => $owner->id,
        'actor_name' => $owner->name,
        'subject_type' => 'deal',
        'subject_id' => $deal->id,
        'number' => 0,
        'title' => 'Northwind website',
        'project_name' => 'Deals',
        'message' => 'mentioned you',
        'excerpt' => 'Call back Friday',
    ]);
    Notification::assertNotSentTo($owner, MentionedInDealCommentNotification::class);
});

it('rejects an empty comment and mentions outside the team', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->post(route('deals.comments.store', $deal), ['body' => '  ', 'mentions' => [UserEloquentModel::factory()->create()->id]])
        ->assertSessionHasErrors(['body' => 'Write a comment first.', 'mentions.0' => 'You can only mention people in your team.']);
});

it('finds no deal to comment on in another team', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $foreign = DealEloquentModel::factory()->create();

    actingAs($owner)->post(route('deals.comments.store', $foreign), ['body' => 'Hi'])->assertNotFound();

    expect(CommentEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
