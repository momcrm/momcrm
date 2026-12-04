<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Rate\RateEloquentModel;
use App\Service\ServiceEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("lists the customer's services with what they cost, leaving archived ones out unless asked", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    $rate = RateEloquentModel::factory()->priced(['AUD' => 4995])->create(['team_id' => $user->current_team_id]);
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Backup', 'rate_id' => $rate->id, 'quantity' => 2]);
    ServiceEloquentModel::factory()->archived()->create([...$ours, 'name' => 'Old backup']);
    ServiceEloquentModel::factory()->create(['name' => 'Another customer']);

    actingAs($user)
        ->get(route('customers.services', $customer->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/workspace/services')
            ->has('services', 1)
            ->where('services.0.lifecycle', 'active')
            ->where('services.0.unit_price_in_cents', 4995)
            ->where('services.0.rental_in_cents', 9990)
            ->where('services.0.customer_name', $customer->name)
            ->has('services.0.location_name')
            ->where('archivedCount', 1)
            ->where('showsArchived', false)
            ->where('workspace.counts.services', 1)
            ->where('serviceForm.rates', fn ($rates): bool => collect($rates)->pluck('id')->contains($rate->id))
            ->where('serviceForm.billingPeriods', [1, 3, 6, 12, 24, 36]),
        );

    actingAs($user)
        ->get(route('customers.services', [$customer->id, 'archived' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('services', 2)
            ->where('services.1.lifecycle', 'archived'),
        );
});

it("prices services in the customer's currency and offers only rates priced in it", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'currency' => 'NZD']);
    $both = RateEloquentModel::factory()->priced(['AUD' => 4995, 'NZD' => 5500])->create(['team_id' => $user->current_team_id]);
    RateEloquentModel::factory()->priced(['AUD' => 1000])->create(['team_id' => $user->current_team_id]);
    ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'rate_id' => $both->id, 'quantity' => 2]);

    actingAs($user)
        ->get(route('customers.services', $customer->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('services.0.currency', 'NZD')
            ->where('services.0.rate.price_in_cents', 5500)
            ->where('services.0.rental_in_cents', 11000)
            ->where('serviceForm.currency', 'NZD')
            ->where('serviceForm.rates', fn ($rates): bool => collect($rates)->pluck('id')->all() === [$both->id]),
        );
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('customers.services', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});
