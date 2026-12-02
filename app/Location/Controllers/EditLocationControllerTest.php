<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Location\LocationEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("opens the location's sheet on its customer's Locations tab", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $location = LocationEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);

    actingAs($user)
        ->get(route('locations.edit', $location->id))
        ->assertRedirectToRoute('customers.locations', [$customer->id, 'location' => $location->id]);
});

it("returns not found for another team's location", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('locations.edit', LocationEloquentModel::factory()->create()->id))
        ->assertNotFound();
});
