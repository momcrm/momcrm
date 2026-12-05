<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

it('works out each figure over every customer the list matches', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $seats = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    $renews = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->ofType(CustomFieldTypeEnum::Date)->create(['team_id' => $teamId]);
    $vip = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $teamId]);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'a@acme.test', 'website' => '', 'custom_fields' => [$seats->id => 10, $renews->id => '2027-03-01', $vip->id => true]]);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'a@acme.test', 'website' => 'https://b.test', 'custom_fields' => [$seats->id => 5, $renews->id => '2026-12-31']]);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'email' => null, 'website' => null, 'custom_fields' => null]);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'c@acme.test', 'website' => null, 'custom_fields' => [$seats->id => 0]]);
    CustomerEloquentModel::factory()->create(['email' => null, 'custom_fields' => null]);

    actingAs($user)
        ->getJson(route('customers.calculations', ['calc' => [
            'email' => 'count_unique',
            'website' => 'percent_empty',
            'phone' => 'count_not_empty',
            "cf:{$seats->id}" => 'sum',
            "cf:{$renews->id}" => 'earliest',
            "cf:{$vip->id}" => 'count_true',
            'name' => 'count_all',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => [
            'email' => 2,
            'website' => 75,
            'phone' => 4,
            "cf:{$seats->id}" => 15,
            "cf:{$renews->id}" => '2026-12-31',
            "cf:{$vip->id}" => 1,
            'name' => 4,
        ]]);

    actingAs($user)
        ->getJson(route('customers.calculations', ['calc' => [
            "cf:{$seats->id}" => 'average',
            "cf:{$renews->id}" => 'latest',
            'email' => 'count_empty',
            "cf:{$vip->id}" => 'count_false',
        ]]))
        ->assertExactJson(['values' => [
            "cf:{$seats->id}" => 5,
            "cf:{$renews->id}" => '2027-03-01',
            'email' => 1,
            "cf:{$vip->id}" => 3,
        ]]);
});

it('works the figures out over the customers the search and filters leave', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme', 'status' => 'active', 'email' => null]);
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme Two', 'status' => 'inactive', 'email' => null]);
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Other', 'status' => 'active', 'email' => null]);

    actingAs($user)
        ->getJson(route('customers.calculations', ['search' => 'acme', 'status' => 'active', 'calc' => ['email' => 'count_empty']]))
        ->assertExactJson(['values' => ['email' => 1]]);
});

it('leaves out columns it has no figures for and figures that make no sense for a column', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->getJson(route('customers.calculations', ['calc' => [
            'email' => 'sum',
            'phone' => 'count_true',
            'balance' => 'count_empty',
            'cf:01a1e8e1-415a-7063-af6d-e53cb3fae381' => 'count_empty',
            'name' => 'median',
            'created_at' => 'latest',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => ['created_at' => now()->toDateString()]]);
});

it('requires authentication', function (): void {
    getJson(route('customers.calculations', ['calc' => ['email' => 'count_empty']]))->assertUnauthorized();
});
