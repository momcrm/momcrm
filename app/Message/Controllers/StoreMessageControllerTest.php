<?php

declare(strict_types=1);

use App\Conversation\ConversationEloquentModel;
use App\ConversationParticipant\ConversationParticipantEloquentModel;
use App\Inbox\Events\InboxChanged;
use App\Message\MessageEloquentModel;
use App\Message\Notifications\MessageReceivedNotification;
use App\TeamUser\TeamUserEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

use function Illuminate\Support\defer;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

it('adds the message, counts it read by the sender, and tells the others', function (): void {
    Notification::fake();
    travelTo('2026-11-25 10:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sam = messagingTeammate($user);
    $conversation = ConversationEloquentModel::factory()->between($user, $sam)->create(['last_message_at' => '2026-11-24 09:00:00']);

    actingAs($user)
        ->post(route('messages.store', $conversation->id), ['body' => 'On my way'])
        ->assertRedirectToRoute('messages.index', ['conversation' => $conversation->id]);

    expect(MessageEloquentModel::query()->sole())
        ->body->toBe('On my way')
        ->user_id->toBe($user->id)
        ->team_id->toBe($user->current_team_id)
        ->and($conversation->refresh()->last_message_at?->toDateTimeString())->toBe('2026-11-25 10:00:00')
        ->and(ConversationParticipantEloquentModel::query()->where('user_id', $user->id)->sole()->last_read_at?->toDateTimeString())->toBe('2026-11-25 10:00:00');
    Notification::assertSentTo($sam, MessageReceivedNotification::class, fn (MessageReceivedNotification $notification): bool => $notification->body === 'On my way');
    Notification::assertNothingSentTo($user);
});

it("returns not found for a conversation the person isn't in", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $theirs = ConversationEloquentModel::factory()->between(messagingTeammate($user), messagingTeammate($user))->create();

    actingAs($user)
        ->post(route('messages.store', $theirs->id), ['body' => 'Hi'])
        ->assertNotFound();

    expect(MessageEloquentModel::query()->withoutGlobalScopes()->exists())->toBeFalse();
});

it('refuses an empty message', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $conversation = ConversationEloquentModel::factory()->between($user, messagingTeammate($user))->create();

    actingAs($user)
        ->post(route('messages.store', $conversation->id), ['body' => ''])
        ->assertSessionHasErrors(['body' => 'Write a message first.']);
});

it("tells every participant's open pages about the new message", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sam = messagingTeammate($user);
    $conversation = ConversationEloquentModel::factory()->between($user, $sam)->create();
    defer()->invoke();
    Event::fake([InboxChanged::class]);

    actingAs($user)->post(route('messages.store', $conversation->id), ['body' => 'On my way']);

    $userIds = Event::dispatched(InboxChanged::class)->map(fn (array $dispatch): string => $dispatch[0]->userId)->sort()->values()->all();
    expect($userIds)->toBe(collect([$user->id, $sam->id])->sort()->values()->all());
});

it('no longer tells someone who was taken out of the team what is said in their conversations', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sam = messagingTeammate($user);
    $gone = messagingTeammate($user);
    $conversation = ConversationEloquentModel::factory()->between($user, $sam)->create();
    ConversationParticipantEloquentModel::query()->create(['conversation_id' => $conversation->id, 'user_id' => $gone->id]);
    TeamUserEloquentModel::query()->where('team_id', $user->current_team_id)->where('user_id', $gone->id)->delete();

    actingAs($user)->post(route('messages.store', $conversation->id), ['body' => 'The new door code is 4471'])->assertSessionHasNoErrors();

    Notification::assertSentTo($sam, MessageReceivedNotification::class);
    Notification::assertNothingSentTo($gone);
});
