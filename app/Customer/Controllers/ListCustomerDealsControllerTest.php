<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it("lists only the company's deals and counts them on its tab", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Northwind']);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    DealEloquentModel::factory()->create([...$ours, 'name' => 'Website', 'created_at' => now()->subDay()]);
    DealEloquentModel::factory()->create([...$ours, 'name' => 'Support plan']);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Another company']);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => null, 'name' => 'No company']);

    actingAs($user)
        ->get(route('customers.deals', $customer->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/workspace/deals')
            ->where('deals.total', 2)
            ->where('deals.data.0.name', 'Support plan')
            ->where('deals.data.0.customer_name', 'Northwind')
            ->where('deals.data.1.name', 'Website')
            ->where('filters.customer', $customer->id)
            ->where('workspace.counts.deals', 2)
            ->where('can.create', true),
        );
});

it("keeps to the company's deals whatever company the query asks for", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $other = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'name' => 'Ours']);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $other->id, 'name' => 'Theirs']);

    actingAs($user)
        ->get(route('customers.deals', $customer->id).'?'.http_build_query(['customer' => $other->id, 'view' => 'board']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.view', 'board')
            ->where('filters.customer', $customer->id)
            ->where('deals.total', 1)
            ->where('deals.data.0.name', 'Ours'),
        );
});

it("returns not found for another team's company", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create();

    actingAs($user)->get(route('customers.deals', $customer->id))->assertNotFound();
});

it('asks a guest to log in', function (): void {
    $customer = CustomerEloquentModel::factory()->create();

    get(route('customers.deals', $customer->id))->assertRedirect(route('login'));
});
