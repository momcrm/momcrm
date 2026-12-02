<?php

declare(strict_types=1);

use App\Asset\AssetEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\Secret\SecretEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("lists the customer's assets", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    AssetEloquentModel::factory()->create([...$ours, 'name' => 'Firewall']);
    AssetEloquentModel::factory()->create(['name' => 'Another customer']);

    actingAs($user)
        ->get(route('customers.assets', $customer->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/workspace/assets')
            ->has('assets', 1)
            ->where('assets.0.name', 'Firewall'),
        );
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('customers.assets', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});

it('opens an asset with its secrets, without their values', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $asset = AssetEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);
    SecretEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'asset_id' => $asset->id, 'title' => 'Admin login']);
    SecretEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'title' => 'Wi-Fi']);

    actingAs($user)
        ->get(route('customers.assets', [$customer->id, 'asset' => $asset->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('opened.asset.id', $asset->id)
            ->has('opened.dates.created_at')
            ->has('opened.secrets', 1)
            ->where('opened.secrets.0.title', 'Admin login')
            ->missing('opened.secrets.0.values'),
        );
});

it('sends the asset its custom field values, the names they link to, and what links to it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    $supplier = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Asset)->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $asset = AssetEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'name' => 'The asset', 'custom_fields' => [$supplier->id => $customer->id]]);
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name_plural' => 'Vehicles']);
    $link = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Asset)->create(['name' => 'Kept at']);
    $van = RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van', 'custom_fields' => [$link->id => $asset->id]]);

    actingAs($user)
        ->get(route('customers.assets', [$customer->id, 'asset' => $asset->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where("opened.asset.custom_fields.{$supplier->id}", $customer->id)
            ->where('customFieldLabels', [$customer->id => 'Acme'])
            ->where('opened.linkedRecords.0.source', 'Vehicles')
            ->where('opened.linkedRecords.0.field', 'Kept at')
            ->where('opened.linkedRecords.0.records.0.title', 'Van'),
        );
});

it('returns not found for an asset of another customer', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create($team);
    $asset = AssetEloquentModel::factory()->create([...$team, 'customer_id' => CustomerEloquentModel::factory()->create($team)->id]);

    actingAs($user)
        ->get(route('customers.assets', [$customer->id, 'asset' => $asset->id]))
        ->assertNotFound();
});

it("sends an asset's change history only when the sheet asks for it", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $asset = AssetEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'name' => 'Old name']);
    actingAs($user);
    $asset->update(['name' => 'New name']);

    $this->get(route('customers.assets', [$customer->id, 'asset' => $asset->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('assetLogs')
            ->reloadOnly('assetLogs', fn (Assert $reload) => $reload
                ->where('assetLogs.total', 2)
                ->where('assetLogs.items.0.event', 'updated')
                ->where('assetLogs.items.0.changes.0.field', 'name')
                ->where('assetLogs.items.0.changes.0.old', 'Old name')
                ->where('assetLogs.items.0.changes.0.new', 'New name'),
            ),
        );
});
