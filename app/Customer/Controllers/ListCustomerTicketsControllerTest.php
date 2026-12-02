<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("shows the tickets page's views limited to the customer's open tickets", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    TicketEloquentModel::factory()->create([...$ours, 'title' => 'Printer jammed']);
    TicketEloquentModel::factory()->closed()->create([...$ours, 'title' => 'Old request']);
    TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'title' => 'Someone else']);

    actingAs($user)
        ->get(route('customers.tickets', $customer->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/workspace/tickets')
            ->where('workspace.customer.id', $customer->id)
            ->where('workspace.counts.tickets', 1)
            ->where('filters.customer', $customer->id)
            ->where('filters.status', 'open')
            ->where('filters.view', 'list')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.title', 'Printer jammed')
            ->has('favoriteTicketIds')
            ->has('options.members')
            ->where('drawer', null),
        );
});

it('applies the toolbar filters and the view, and opens a ticket in the drawer', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    TicketEloquentModel::factory()->create([...$ours, 'title' => 'Printer jammed']);
    $closed = TicketEloquentModel::factory()->closed()->create([...$ours, 'title' => 'Old request', 'assignee_id' => $user->id]);
    TicketEloquentModel::factory()->closed()->create([...$ours, 'title' => 'Old and unassigned']);
    TicketEloquentModel::factory()->closed()->create(['team_id' => $user->current_team_id, 'title' => 'Someone else', 'assignee_id' => $user->id]);

    actingAs($user)
        ->get(route('customers.tickets', ['customer' => $customer->id, 'status' => 'closed', 'assignee' => 'me', 'view' => 'table', 'ticket' => $closed->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.customer', $customer->id)
            ->where('filters.view', 'table')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.title', 'Old request')
            ->where('drawer.id', $closed->id),
        );
});

it("lists subtasks under their ticket, and leaves them out of the tab's count", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    $parent = TicketEloquentModel::factory()->create([...$ours, 'title' => 'Set up the office']);
    TicketEloquentModel::factory()->create([...$ours, 'title' => 'Order the desks', 'parent_id' => $parent->id]);

    actingAs($user)
        ->get(route('customers.tickets', $customer->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('workspace.counts.tickets', 1)
            ->has('tickets.data', 1)
            ->where('tickets.data.0.title', 'Set up the office')
            ->where('tickets.data.0.subtasks_count', 1),
        );
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('customers.tickets', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});
