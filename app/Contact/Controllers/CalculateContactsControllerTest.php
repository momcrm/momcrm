<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

it('works out each figure over every contact the list matches', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $other = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $age = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $acme->id, 'email' => 'a@acme.test', 'mobile_phone' => '', 'is_primary' => true, 'portal_access' => true, 'custom_fields' => [$age->id => 30]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $acme->id, 'email' => null, 'mobile_phone' => '0400 000 000', 'custom_fields' => [$age->id => 50]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $other->id, 'email' => null, 'mobile_phone' => null, 'is_primary' => true]);
    ContactEloquentModel::factory()->create(['email' => null, 'is_primary' => true]);

    actingAs($user)
        ->getJson(route('contacts.calculations', ['calc' => [
            'customer' => 'count_unique',
            'email' => 'count_empty',
            'mobile_phone' => 'percent_not_empty',
            'is_primary' => 'count_true',
            'portal_access' => 'count_false',
            "cf:{$age->id}" => 'average',
            'name' => 'count_not_empty',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => [
            'customer' => 2,
            'email' => 2,
            'mobile_phone' => 33.3,
            'is_primary' => 2,
            'portal_access' => 2,
            "cf:{$age->id}" => 40,
            'name' => 3,
        ]]);
});

it('works the figures out over the contacts the search and filters leave', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme']);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $acme->id, 'portal_access' => true, 'email' => null]);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $acme->id, 'portal_access' => false, 'email' => null]);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'portal_access' => true, 'email' => null]);

    actingAs($user)
        ->getJson(route('contacts.calculations', ['search' => 'acme', 'portal' => '1', 'calc' => ['email' => 'count_empty']]))
        ->assertExactJson(['values' => ['email' => 1]]);
});

it('works the figures out over the contacts the marketing emails filter leaves', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'Out@acme.test', 'is_primary' => true]);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'in@acme.test', 'is_primary' => true]);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $user->current_team_id, 'email' => 'out@acme.test']);

    actingAs($user)
        ->getJson(route('contacts.calculations', ['marketing' => 'unsubscribed', 'calc' => ['is_primary' => 'count_true']]))
        ->assertExactJson(['values' => ['is_primary' => 1]]);
});

it("works the figures out over one company's contacts for its Contacts tab", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    ContactEloquentModel::factory()->count(2)->create(['team_id' => $user->current_team_id, 'customer_id' => $acme->id, 'email' => null]);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => null]);

    actingAs($user)
        ->getJson(route('contacts.calculations', ['customer' => $acme->id, 'calc' => ['email' => 'count_empty']]))
        ->assertExactJson(['values' => ['email' => 2]]);
});

it('leaves out columns it has no figures for and figures that make no sense for a column', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->getJson(route('contacts.calculations', ['calc' => [
            'email' => 'sum',
            'is_primary' => 'latest',
            'team_id' => 'count_empty',
            'name' => 'median',
            'created_at' => 'latest',
        ]]))
        ->assertOk()
        ->assertExactJson(['values' => ['created_at' => now()->toDateString()]]);
});

it('requires authentication', function (): void {
    getJson(route('contacts.calculations', ['calc' => ['email' => 'count_empty']]))->assertUnauthorized();
});
