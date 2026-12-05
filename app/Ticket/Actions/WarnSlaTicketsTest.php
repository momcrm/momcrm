<?php

declare(strict_types=1);

use App\Ticket\Actions\WarnSlaTickets;
use App\Ticket\Notifications\TicketSlaDueSoonNotification;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

function slaDue(array $attributes): TicketEloquentModel
{
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $attributes['team_id']]);
    $ticket->forceFill($attributes)->saveQuietly();

    return $ticket;
}

it('warns the assignee once before a deadline runs out', function (): void {
    Notification::fake();
    $now = CarbonImmutable::parse('2026-12-07 10:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $mine = ['team_id' => $user->current_team_id, 'assignee_id' => $user->id];
    $soon = slaDue([...$mine, 'response_due_at' => $now->addMinutes(20)]);
    slaDue([...$mine, 'response_due_at' => $now->addHours(2)]);
    slaDue([...$mine, 'response_due_at' => $now->addMinutes(20), 'first_responded_at' => $now->subMinute()]);
    $late = slaDue([...$mine, 'resolution_due_at' => $now->subMinutes(5)]);

    expect(WarnSlaTickets::run($now))->toBe(2)
        ->and(WarnSlaTickets::run($now))->toBe(0);

    Notification::assertSentTo($user, TicketSlaDueSoonNotification::class, fn (TicketSlaDueSoonNotification $n): bool => $n->ticket->is($soon) && $n->message === 'SLA response due soon');
    Notification::assertSentTo($user, TicketSlaDueSoonNotification::class, fn (TicketSlaDueSoonNotification $n): bool => $n->ticket->is($late) && $n->message === 'SLA resolution overdue');
    Notification::assertCount(2);
    expect($soon->refresh()->response_warned_at)->not->toBeNull();
});

it('warns the team when nobody is assigned, and skips closed tickets', function (): void {
    Notification::fake();
    $now = CarbonImmutable::parse('2026-12-07 10:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    slaDue(['team_id' => $user->current_team_id, 'response_due_at' => $now->addMinutes(10)]);
    $closed = TicketEloquentModel::factory()->closed()->create(['team_id' => $user->current_team_id]);
    $closed->forceFill(['response_due_at' => $now->addMinutes(10)])->saveQuietly();

    expect(WarnSlaTickets::run($now))->toBe(1);

    Notification::assertSentTo($user, TicketSlaDueSoonNotification::class);
});
