<?php

declare(strict_types=1);

use App\Choice\ChoiceEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Favorite\FavoriteEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Ticket\Notifications\TicketDueSoonNotification;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('shares the open ticket (not subtask) and unread notification counts shown in the sidebar', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ticket = fn (array $attributes) => TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, ...$attributes]);

    $ticket(['assignee_id' => $user->id]);
    $ticket(['assignee_id' => null, 'status_id' => ticketStatusId($user->current_team_id, 'In progress')]);
    $ticket(['assignee_id' => $user->id, 'status_id' => ticketStatusId($user->current_team_id, 'Closed')]);
    $ticket(['parent_id' => $ticket([])->id, 'assignee_id' => $user->id]);
    TicketEloquentModel::factory()->create();
    $user->notify(new TicketDueSoonNotification(TicketEloquentModel::query()->first()));

    actingAs($user)
        ->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sidebarCounts.openTickets', 3)
            ->where('sidebarCounts.myOpenTickets', 1)
            ->where('sidebarCounts.unreadNotifications', 1),
        );
});

it("shares the current team's choices in order, flagging archived ones", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $user->current_team_id, 'name' => 'Retired', 'archived_at' => now()]);
    ChoiceEloquentModel::factory()->ticketPriority()->create(['name' => 'Another team']);

    actingAs($user)
        ->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('choices.ticket_priority', fn ($priorities): bool => collect($priorities)->reject(fn (array $priority): bool => $priority['is_archived'])->pluck('name')->values()->all() === ['Urgent', 'High', 'Normal', 'Low']
                && collect($priorities)->filter(fn (array $priority): bool => $priority['is_archived'])->pluck('name')->values()->all() === ['Retired'])
            ->where('choices.ticket_priority.0.icon', 'chevrons-up')
            ->where('choices.ticket_priority.2.is_default', true)
            ->has('choices.ticket_status', 5),
        );
});

it("shares the current team's live custom fields by record type, in order", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $teamId = $user->current_team_id;
    CustomFieldEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Second', 'position' => 1]);
    CustomFieldEloquentModel::factory()->select(['Gold'])->create(['team_id' => $teamId, 'name' => 'First', 'position' => 0]);
    CustomFieldEloquentModel::factory()->archived()->create(['team_id' => $teamId]);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->create(['team_id' => $teamId, 'name' => 'Region']);
    CustomFieldEloquentModel::factory()->create();

    actingAs($user)
        ->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('customFields.ticket', 2)
            ->where('customFields.ticket.0.name', 'First')
            ->where('customFields.ticket.0.type', 'select')
            ->where('customFields.ticket.0.options.0.name', 'Gold')
            ->where('customFields.ticket.1.name', 'Second')
            ->has('customFields.customer', 1)
            ->where('customFields.customer.0.name', 'Region')
            ->where('customFields.contact', [])
            ->where('customFields.project', []),
        );
});

it("shares the team's live custom objects, in order, for the sidebar", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $teamId = $user->current_team_id;
    CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'name_plural' => 'Licences', 'position' => 1]);
    CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'name_plural' => 'Vehicles', 'position' => 0, 'icon' => 'truck']);
    CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $teamId]);
    CustomObjectEloquentModel::factory()->create();

    actingAs($user)
        ->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sidebarCounts.objects', 2)
            ->where('sidebarCounts.objects.0.name_plural', 'Vehicles')
            ->where('sidebarCounts.objects.0.icon', 'truck')
            ->where('sidebarCounts.objects.1.name_plural', 'Licences'),
        );
});

it('shares what the person starred in the order they starred it, and leaves starred projects out of recent ones', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $teamId = $user->current_team_id;
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Acme']);
    $starredProject = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Website', 'hue' => 200]);
    $recentProject = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Rebrand']);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customer->id, 'title' => 'Printer jam']);
    $archivedTicket = TicketEloquentModel::factory()->archived()->create(['team_id' => $teamId, 'customer_id' => $customer->id]);

    FavoriteEloquentModel::factory()->forFavoritable($ticket, $user)->create(['created_at' => now()->subMinutes(3)]);
    FavoriteEloquentModel::factory()->forFavoritable($starredProject, $user)->create(['created_at' => now()->subMinutes(2)]);
    FavoriteEloquentModel::factory()->forFavoritable($archivedTicket, $user)->create(['created_at' => now()->subMinute()]);
    FavoriteEloquentModel::factory()->forFavoritable($customer, $user)->create(['created_at' => now()]);
    FavoriteEloquentModel::factory()->forFavoritable($recentProject)->create();

    actingAs($user)
        ->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sidebarCounts.favorites', [
                ['type' => 'ticket', 'id' => $ticket->id, 'name' => 'Printer jam', 'hue' => null],
                ['type' => 'project', 'id' => $starredProject->id, 'name' => 'Website', 'hue' => 200],
                ['type' => 'customer', 'id' => $customer->id, 'name' => 'Acme', 'hue' => null],
            ])
            ->where('sidebarCounts.projects', fn ($projects): bool => collect($projects)->pluck('name')->all() === ['Rebrand']),
        );
});

it("shares the current team's sidebar order", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $user->currentTeam()->update(['sidebar_layout' => [
        'sections' => [['type' => 'links', 'title' => 'Daily', 'items' => ['tickets', 'inbox']]],
        'hidden' => ['home'],
    ]]);

    actingAs($user)
        ->get(route('tickets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sidebarLayout.sections.0', ['type' => 'links', 'title' => 'Daily', 'items' => ['tickets', 'inbox']])
            ->where('sidebarLayout.sections.1', ['type' => 'links', 'title' => null, 'items' => ['my-tickets']])
            ->where('sidebarLayout.hidden', ['home']),
        );
});

it("reloads the sidebar counts when the person's inbox or the team's tickets change", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);

    $response = actingAs($user)->get(route('dashboard'))->assertOk();

    expect(liveListeners($response, 'sidebarCounts'))->toBe([
        "private-inbox.{$user->id} inbox.changed",
        "private-teams.{$user->current_team_id}.tickets ticket.changed",
    ]);
});

it('tells guests whether they may sign up without an invitation', function (bool $openSignUp, bool $hasUsers, bool $canSignUp): void {
    config()->set('app.open_signup', $openSignUp);

    if ($hasUsers) {
        UserEloquentModel::factory()->withPersonalTeam()->create();
    }

    get(route('home'))->assertInertia(fn (Assert $page) => $page->where('canSignUp', $canSignUp));
})->with([
    'open' => [true, true, true],
    'closed' => [false, true, false],
    'closed, but no account yet' => [false, false, true],
]);
