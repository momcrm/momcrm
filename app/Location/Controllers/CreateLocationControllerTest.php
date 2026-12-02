<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("opens the add-location dialog on the customer's Locations tab", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->get(route('locations.create', $customer->id))
        ->assertRedirectToRoute('customers.locations', [$customer->id, 'new' => 1]);
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('locations.create', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});
