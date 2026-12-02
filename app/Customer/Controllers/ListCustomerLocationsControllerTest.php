<?php

declare(strict_types=1);

use App\Asset\AssetEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Location\LocationEloquentModel;
use App\Record\RecordEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("lists the customer's locations", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    LocationEloquentModel::factory()->create([...$ours, 'name' => 'Head office']);
    LocationEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Elsewhere']);

    actingAs($user)
        ->get(route('customers.locations', $customer->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/workspace/locations')
            ->has('locations', 1)
            ->where('locations.0.name', 'Head office'),
        );
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('customers.locations', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});

it('opens a location with the assets kept there', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id])->id];
    $location = LocationEloquentModel::factory()->create([...$ours, 'name' => 'Head office']);
    AssetEloquentModel::factory()->create([...$ours, 'location_id' => $location->id, 'name' => 'Firewall']);
    AssetEloquentModel::factory()->create([...$ours, 'location_id' => null, 'name' => 'Laptop']);

    actingAs($user)
        ->get(route('customers.locations', [$ours['customer_id'], 'location' => $location->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('opened.location.name', 'Head office')
            ->where('opened.can.update', true)
            ->has('opened.dates.created_at')
            ->has('opened.assets', 1)
            ->where('opened.assets.0.name', 'Firewall'),
        );
});

it('sends the location its custom field values, the names they link to, and what links to it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    $supplier = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Location)->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $location = LocationEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'custom_fields' => [$supplier->id => $customer->id]]);
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name_plural' => 'Vehicles']);
    $link = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Location)->create(['name' => 'Kept at']);
    RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van', 'custom_fields' => [$link->id => $location->id]]);

    actingAs($user)
        ->get(route('customers.locations', [$customer->id, 'location' => $location->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where("opened.location.custom_fields.{$supplier->id}", $customer->id)
            ->where('customFieldLabels', [$customer->id => 'Acme'])
            ->where('opened.linkedRecords.0.source', 'Vehicles')
            ->where('opened.linkedRecords.0.field', 'Kept at')
            ->where('opened.linkedRecords.0.records.0.title', 'Van'),
        );
});

it('returns not found for a location of another customer', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create($team);
    $location = LocationEloquentModel::factory()->create([...$team, 'customer_id' => CustomerEloquentModel::factory()->create($team)->id]);

    actingAs($user)
        ->get(route('customers.locations', [$customer->id, 'location' => $location->id]))
        ->assertNotFound();
});
