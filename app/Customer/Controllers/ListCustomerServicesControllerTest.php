<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\Location\LocationEloquentModel;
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
    ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Another customer']);

    actingAs($user)
        ->get(route('customers.services', $customer->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/workspace/services')
            ->has('services.data', 1)
            ->where('services.total', 1)
            ->where('services.data.0.lifecycle', 'active')
            ->where('services.data.0.unit_price_in_cents', 4995)
            ->where('services.data.0.rental_in_cents', 9990)
            ->where('services.data.0.customer_name', $customer->name)
            ->has('services.data.0.location_name')
            ->where('filters.status', null)
            ->where('filters.customer', $customer->id)
            ->where('filters.sort', 'name')
            ->where('archivedCount', 1)
            ->where('rates', fn ($rates): bool => collect($rates)->pluck('id')->contains($rate->id))
            ->where('workspace.counts.services', 1)
            ->where('serviceForm.rates', fn ($rates): bool => collect($rates)->pluck('id')->contains($rate->id))
            ->where('serviceForm.billingPeriods', [1, 3, 6, 12, 24, 36]),
        );

    actingAs($user)
        ->get(route('customers.services', [$customer->id, 'status' => 'archived']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('services.data', 1)
            ->where('services.data.0.name', 'Old backup')
            ->where('filters.status', 'archived'),
        );
});

it("searches, filters and sorts the customer's services, never showing another company's", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Backup', 'quantity' => 1, 'auto_renew' => true]);
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Hosting', 'quantity' => 5, 'auto_renew' => false]);
    ServiceEloquentModel::factory()->inactive()->create([...$ours, 'name' => 'Antivirus', 'quantity' => 3, 'auto_renew' => true]);
    ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Backup elsewhere', 'auto_renew' => true]);

    $names = fn (array $query): array => actingAs($user)
        ->get(route('customers.services', [$customer->id, ...$query]))
        ->inertiaProps('services.data');

    expect(collect($names([]))->pluck('name')->all())->toBe(['Antivirus', 'Backup', 'Hosting'])
        ->and(collect($names(['search' => 'backup']))->pluck('name')->all())->toBe(['Backup'])
        ->and(collect($names(['status' => 'inactive']))->pluck('name')->all())->toBe(['Antivirus'])
        ->and(collect($names(['auto_renew' => '1']))->pluck('name')->all())->toBe(['Antivirus', 'Backup'])
        ->and(collect($names(['sort' => 'quantity', 'direction' => 'desc']))->pluck('name')->all())->toBe(['Hosting', 'Antivirus', 'Backup']);

    $other = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->get(route('customers.services', $customer->id)."?customer={$other->id}")
        ->assertInertia(fn (Assert $page) => $page->where('services.data', fn ($rows): bool => collect($rows)->pluck('name')->all() === ['Antivirus', 'Backup', 'Hosting']));
});

it("sorts the customer's services by their rate's or location's name", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    $basic = RateEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Basic']);
    $premium = RateEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Premium']);
    $branch = LocationEloquentModel::factory()->create([...$ours, 'name' => 'Branch']);
    $office = LocationEloquentModel::factory()->create([...$ours, 'name' => 'Office']);
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Alpha', 'rate_id' => $premium->id, 'location_id' => $branch->id]);
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Beta', 'rate_id' => $basic->id, 'location_id' => $office->id]);

    $names = fn (array $query): array => collect(actingAs($user)
        ->get(route('customers.services', [$customer->id, ...$query]))
        ->inertiaProps('services.data'))->pluck('name')->all();

    expect($names(['sort' => 'rate']))->toBe(['Beta', 'Alpha'])
        ->and($names(['sort' => 'rate', 'direction' => 'desc']))->toBe(['Alpha', 'Beta'])
        ->and($names(['sort' => 'location', 'direction' => 'desc']))->toBe(['Beta', 'Alpha']);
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
            ->where('services.data.0.currency', 'NZD')
            ->where('services.data.0.rate.price_in_cents', 5500)
            ->where('services.data.0.rental_in_cents', 11000)
            ->where('serviceForm.currency', 'NZD')
            ->where('serviceForm.rates', fn ($rates): bool => collect($rates)->pluck('id')->all() === [$both->id]),
        );
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('customers.services', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});

it("filters and sorts the customer's services by a custom field, and says what each may change", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $tier = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Service)->select(['Gold', 'Silver'])->create(['team_id' => $teamId]);
    [$gold, $silver] = array_column($tier->options, 'id');
    $ours = ['team_id' => $teamId, 'customer_id' => $customer->id];
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Alpha', 'custom_fields' => [$tier->id => $silver]]);
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Beta', 'custom_fields' => [$tier->id => $gold]]);
    ServiceEloquentModel::factory()->create([...$ours, 'name' => 'Gamma']);

    $names = fn (array $query): array => collect(actingAs($user)
        ->get(route('customers.services', [$customer->id, ...$query]))
        ->inertiaProps('services.data'))->pluck('name')->all();

    expect($names(['cf' => [$tier->id => $gold]]))->toBe(['Beta'])
        ->and($names(['cf' => [$tier->id => 'none']]))->toBe(['Gamma'])
        ->and($names(['sort' => "cf:{$tier->id}", 'direction' => 'desc']))->toBe(['Alpha', 'Beta', 'Gamma']);

    actingAs($user)
        ->get(route('customers.services', $customer->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('services.data.0.can.update', true)
            ->where('filters.custom_fields', []),
        );
});
