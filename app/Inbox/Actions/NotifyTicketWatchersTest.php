<?php

declare(strict_types=1);

use App\Favorite\FavoriteEloquentModel;
use App\Inbox\Actions\NotifyTicketWatchers;
use App\TeamUser\TeamUserEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

it('counts the assignee and whoever starred the ticket as watching it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $assignee = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'assignee_id' => $assignee->id]);
    FavoriteEloquentModel::factory()->forFavoritable($ticket, $owner)->create();

    expect(NotifyTicketWatchers::watchers($ticket)->pluck('id')->sort()->values()->all())
        ->toBe(collect([$owner->id, $assignee->id])->sort()->values()->all());
});

it('no longer counts someone who was taken out of the team, whatever they starred or were assigned', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $assignee = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $starrer = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'assignee_id' => $assignee->id]);
    FavoriteEloquentModel::factory()->forFavoritable($ticket, $starrer)->create();
    TeamUserEloquentModel::query()->where('team_id', $owner->current_team_id)->whereIn('user_id', [$assignee->id, $starrer->id])->delete();

    expect(NotifyTicketWatchers::watchers($ticket))->toBeEmpty();
});
