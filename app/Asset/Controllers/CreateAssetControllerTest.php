<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("opens the add asset dialog on the customer's assets tab", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->get(route('assets.create', $customer->id))
        ->assertRedirect(route('customers.assets', [$customer->id, 'new' => 1]));
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('assets.create', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});
