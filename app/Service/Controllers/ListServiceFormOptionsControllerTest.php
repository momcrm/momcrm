<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Location\LocationEloquentModel;
use App\Rate\RateEloquentModel;
use App\Service\ServiceEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("offers the rates priced in the company's currency and the company's locations", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create([...$team, 'currency' => 'NZD']);
    $priced = RateEloquentModel::factory()->priced(['NZD' => 5500])->create($team);
    RateEloquentModel::factory()->priced(['AUD' => 1000])->create($team);
    $office = LocationEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id]);
    LocationEloquentModel::factory()->create($team);
    $service = ServiceEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'rate_id' => $priced->id]);

    actingAs($user)
        ->getJson(route('services.form-options', $service->id))
        ->assertOk()
        ->assertJsonPath('currency', 'NZD')
        ->assertJsonPath('rates.*.id', [$priced->id])
        ->assertJsonPath('locations.*.id', [$office->id]);
});

it("returns not found for another team's service", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->getJson(route('services.form-options', ServiceEloquentModel::factory()->create()->id))
        ->assertNotFound();
});

it('forbids someone an access rule stops from updating services', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['service'], 'actions' => ['update']]);

    actingAs($member)
        ->getJson(route('services.form-options', ServiceEloquentModel::factory()->create(['team_id' => $owner->current_team_id])->id))
        ->assertForbidden();
});
