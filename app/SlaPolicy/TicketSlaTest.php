<?php

declare(strict_types=1);

use App\Choice\ChoiceEloquentModel;
use App\Comment\Actions\CreateComment;
use App\Comment\Comment;
use App\Comment\CommentVisibilityEnum;
use App\Customer\CustomerEloquentModel;
use App\Holiday\HolidayEloquentModel;
use App\SlaPolicy\SlaPolicyEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use App\WorkSchedule\WorkScheduleEloquentModel;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    CarbonImmutable::setTestNow('2026-12-07 10:00:00');
    $this->user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $this->teamId = $this->user->current_team_id;
    $this->urgent = ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $this->teamId]);
    $this->low = ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $this->teamId]);
    $this->customer = CustomerEloquentModel::factory()->create(['team_id' => $this->teamId]);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function slaTicket(array $attributes = []): TicketEloquentModel
{
    return TicketEloquentModel::factory()->create([
        'team_id' => test()->teamId,
        'customer_id' => test()->customer->id,
        'priority_id' => test()->urgent->id,
        ...$attributes,
    ]);
}

it('times a new ticket against the team default', function (): void {
    $policy = SlaPolicyEloquentModel::factory()->default()->targets([
        $this->urgent->id => ['response' => 30, 'resolution' => 240],
    ])->create(['team_id' => $this->teamId]);

    $ticket = slaTicket();

    expect($ticket->sla_policy_id)->toBe($policy->id)
        ->and($ticket->response_due_at?->toDateTimeString())->toBe('2026-12-07 10:30:00')
        ->and($ticket->resolution_due_at?->toDateTimeString())->toBe('2026-12-07 14:00:00');
});

it('holds a company to its own policy, in its hours', function (): void {
    SlaPolicyEloquentModel::factory()->default()->targets([$this->urgent->id => ['response' => 30]])->create(['team_id' => $this->teamId]);
    $schedule = WorkScheduleEloquentModel::factory()->forTeam($this->teamId)->weekdays('09:00', '17:00')->create();
    HolidayEloquentModel::factory()->forTeam($this->teamId)->on('2026-12-08')->create();
    $own = SlaPolicyEloquentModel::factory()->targets([$this->urgent->id => ['response' => 480, 'resolution' => null]])
        ->create(['team_id' => $this->teamId, 'work_schedule_id' => $schedule->id]);
    $this->customer->forceFill(['sla_policy_id' => $own->id])->save();

    $ticket = slaTicket();

    // 7 hours left on Monday, Tuesday is a holiday, the last hour on Wednesday.
    expect($ticket->sla_policy_id)->toBe($own->id)
        ->and($ticket->response_due_at?->toDateTimeString())->toBe('2026-12-09 10:00:00')
        ->and($ticket->resolution_due_at)->toBeNull();
});

it('leaves a ticket untimed without a company, as a subtask, or for a priority not timed', function (): void {
    SlaPolicyEloquentModel::factory()->default()->targets([$this->urgent->id => ['response' => 30]])->create(['team_id' => $this->teamId]);
    $parent = slaTicket();

    expect(slaTicket(['customer_id' => null])->response_due_at)->toBeNull()
        ->and(slaTicket(['parent_id' => $parent->id])->response_due_at)->toBeNull()
        ->and(slaTicket(['priority_id' => $this->low->id])->sla_policy_id)->toBeNull();
});

it('times the ticket again from when it was raised when its priority changes', function (): void {
    SlaPolicyEloquentModel::factory()->default()->targets([
        $this->urgent->id => ['response' => 30],
        $this->low->id => ['response' => 600],
    ])->create(['team_id' => $this->teamId]);
    $ticket = slaTicket(['priority_id' => $this->low->id]);
    $ticket->forceFill(['response_warned_at' => now()])->save();

    CarbonImmutable::setTestNow('2026-12-07 10:20:00');
    $ticket->update(['priority_id' => $this->urgent->id]);

    expect($ticket->refresh()->response_due_at?->toDateTimeString())->toBe('2026-12-07 10:30:00')
        ->and($ticket->response_warned_at)->toBeNull();
});

it('takes a member\'s first reply to the client as the first response', function (): void {
    $ticket = slaTicket();
    $comment = fn (string $visibility, ?string $userId) => CreateComment::fromComment(Comment::new()
        ->setTeamId($this->teamId)
        ->setTicketId($ticket->id)
        ->setUserId($userId)
        ->setSenderEmail($userId === null ? 'sam@acme.test' : null)
        ->setBody('Hello')
        ->setVisibility($visibility));

    $comment(CommentVisibilityEnum::Internal->value, $this->user->id);
    $comment(CommentVisibilityEnum::Public->value, null);
    expect($ticket->refresh()->first_responded_at)->toBeNull();

    $comment(CommentVisibilityEnum::Public->value, $this->user->id);
    expect($ticket->refresh()->first_responded_at?->toDateTimeString())->toBe('2026-12-07 10:00:00');

    CarbonImmutable::setTestNow('2026-12-07 11:00:00');
    $comment(CommentVisibilityEnum::Public->value, $this->user->id);
    expect($ticket->refresh()->first_responded_at?->toDateTimeString())->toBe('2026-12-07 10:00:00');
});
