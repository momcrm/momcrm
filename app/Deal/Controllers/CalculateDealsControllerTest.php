<?php

declare(strict_types=1);

use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Deal\DealEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

it('works out each figure over every deal the list matches, weighting amounts by their probability', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $score = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'amount_in_cents' => 150_000, 'probability' => 50, 'expected_close_on' => '2027-01-31', 'owner_id' => $user->id, 'custom_fields' => [$score->id => 30]]);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'amount_in_cents' => 50_000, 'probability' => 10, 'owner_id' => $user->id, 'custom_fields' => [$score->id => 50]]);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'amount_in_cents' => null, 'probability' => 90]);
    DealEloquentModel::factory()->create(['amount_in_cents' => 999_999]);

    actingAs($user)
        ->getJson(route('deals.calculations', ['calc' => [
            'name' => 'count_not_empty',
            'amount' => 'sum',
            'weighted_amount' => 'sum',
            'expected_close_on' => 'count_empty',
            'owner' => 'count_unique',
            "cf:{$score->id}" => 'average',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => [
            'name' => 3,
            'amount' => 2000,
            'weighted_amount' => 800,
            'expected_close_on' => 2,
            'owner' => 1,
            "cf:{$score->id}" => 40,
        ]]);
});

it('works the figures out over the deals the search and filters leave', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Northwind website', 'owner_id' => $user->id, 'amount_in_cents' => 100]);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Northwind support', 'owner_id' => null, 'amount_in_cents' => 200]);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Contoso', 'owner_id' => $user->id, 'amount_in_cents' => 400]);

    actingAs($user)
        ->getJson(route('deals.calculations', ['search' => 'northwind', 'owner' => $user->id, 'calc' => ['amount' => 'sum']]))
        ->assertExactJson(['values' => ['amount' => 1]]);
});

it('leaves out columns it has no figures for and figures that make no sense for a column', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->getJson(route('deals.calculations', ['calc' => [
            'name' => 'sum',
            'team_id' => 'count_empty',
            'status' => 'nonsense',
            'created_at' => 'latest',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => ['created_at' => now()->toDateString()]]);
});

it('requires authentication', function (): void {
    getJson(route('deals.calculations', ['calc' => ['name' => 'count_all']]))->assertUnauthorized();
});
