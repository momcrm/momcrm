<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Rate\RateEloquentModel;
use App\Service\ServiceEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('works out each figure over every service the list matches', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $rate = RateEloquentModel::factory()->create($team);
    ServiceEloquentModel::factory()->create([...$team, 'rate_id' => $rate->id, 'quantity' => 2, 'auto_renew' => true, 'short_name' => null, 'ends_on' => '2027-03-01']);
    ServiceEloquentModel::factory()->create([...$team, 'rate_id' => $rate->id, 'quantity' => 4, 'auto_renew' => false, 'short_name' => 'web', 'ends_on' => '2027-01-15']);
    ServiceEloquentModel::factory()->archived()->create([...$team, 'quantity' => 100]);
    ServiceEloquentModel::factory()->create(['quantity' => 100]);

    actingAs($user)
        ->getJson(route('services.calculations', ['calc' => [
            'quantity' => 'sum',
            'rate' => 'count_unique',
            'auto_renew' => 'count_true',
            'short_name' => 'count_empty',
            'ends_on' => 'earliest',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => [
            'quantity' => 6,
            'rate' => 1,
            'auto_renew' => 1,
            'short_name' => 1,
            'ends_on' => '2027-01-15',
        ]]);
});

it("works the figures out over one company's services, as filtered, for its Services tab", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $acme = CustomerEloquentModel::factory()->create($team);
    ServiceEloquentModel::factory()->create([...$team, 'customer_id' => $acme->id, 'quantity' => 2]);
    ServiceEloquentModel::factory()->inactive()->create([...$team, 'customer_id' => $acme->id, 'quantity' => 3]);
    ServiceEloquentModel::factory()->create([...$team, 'quantity' => 7]);

    actingAs($user)
        ->getJson(route('services.calculations', ['customer' => $acme->id, 'status' => 'active', 'calc' => ['quantity' => 'sum']]))
        ->assertExactJson(['values' => ['quantity' => 2]]);
});

it('works out figures over a custom field, filtered by another', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $seats = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Service)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    $tier = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Service)->select(['Gold', 'Silver'])->create(['team_id' => $teamId]);
    $gold = $tier->options[0]['id'];
    ServiceEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [$seats->id => 10, $tier->id => $gold]]);
    ServiceEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [$seats->id => 30, $tier->id => $gold]]);
    ServiceEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [$seats->id => 99]]);

    actingAs($user)
        ->getJson(route('services.calculations', ['cf' => [$tier->id => $gold], 'calc' => ["cf:{$seats->id}" => 'sum']]))
        ->assertExactJson(['values' => ["cf:{$seats->id}" => 40]]);
});

it('leaves out columns it has no figures for and figures that make no sense for a column', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->getJson(route('services.calculations', ['calc' => [
            'name' => 'sum',
            'auto_renew' => 'latest',
            'team_id' => 'count_empty',
            'quantity' => 'median',
        ]]))
        ->assertExactJson(['values' => []]);
});
