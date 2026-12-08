<?php

declare(strict_types=1);

use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

it('works out each figure over every lead the list matches', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $score = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => null, 'organization' => 'Northwind', 'email' => null, 'annual_revenue_in_cents' => 150_000, 'owner_id' => $user->id, 'custom_fields' => [$score->id => 30]]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'kim@two.test', 'annual_revenue_in_cents' => 50_000, 'owner_id' => $user->id, 'custom_fields' => [$score->id => 50]]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => null, 'annual_revenue_in_cents' => null]);
    LeadEloquentModel::factory()->create(['email' => null, 'annual_revenue_in_cents' => 999_999]);

    actingAs($user)
        ->getJson(route('leads.calculations', ['calc' => [
            'name' => 'count_not_empty',
            'email' => 'count_empty',
            'annual_revenue' => 'sum',
            'owner' => 'count_unique',
            "cf:{$score->id}" => 'average',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => [
            'name' => 3,
            'email' => 2,
            'annual_revenue' => 2000,
            'owner' => 1,
            "cf:{$score->id}" => 40,
        ]]);
});

it('works the figures out over the leads the search and filters leave', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'organization' => 'Northwind', 'owner_id' => $user->id, 'email' => null]);
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'organization' => 'Northwind', 'owner_id' => null, 'email' => null]);
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'organization' => 'Contoso', 'owner_id' => $user->id, 'email' => null]);

    actingAs($user)
        ->getJson(route('leads.calculations', ['search' => 'northwind', 'owner' => $user->id, 'calc' => ['email' => 'count_empty']]))
        ->assertExactJson(['values' => ['email' => 1]]);
});

it('leaves out columns it has no figures for and figures that make no sense for a column', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->getJson(route('leads.calculations', ['calc' => [
            'email' => 'sum',
            'team_id' => 'count_empty',
            'status' => 'nonsense',
            'created_at' => 'latest',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => ['created_at' => now()->toDateString()]]);
});

it('requires authentication', function (): void {
    getJson(route('leads.calculations', ['calc' => ['email' => 'count_empty']]))->assertUnauthorized();
});
