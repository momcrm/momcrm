<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

it('changes only the fields sent and goes back to the page', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create([
        'team_id' => $user->current_team_id,
        'name' => 'Acme',
        'email' => 'hello@acme.test',
        'tax_id' => '12 345 678 901',
        'tax_id_label' => 'ABN',
        'status' => 'active',
    ]);

    actingAs($user)
        ->from(route('customers.index'))
        ->patch(route('customers.patch', $customer->id), ['phone' => '0400 000 000', 'status' => 'inactive'])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('customers.index');

    expect($customer->fresh())
        ->name->toBe('Acme')
        ->email->toBe('hello@acme.test')
        ->tax_id->toBe('12 345 678 901')
        ->tax_id_label->toBe('ABN')
        ->phone->toBe('0400 000 000')
        ->status->toBe('inactive');
});

it('clears a field sent empty', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'hello@acme.test']);

    actingAs($user)
        ->patch(route('customers.patch', $customer->id), ['email' => null])
        ->assertSessionHasNoErrors();

    expect($customer->fresh()->email)->toBeNull();
});

it('checks a change with the rules of the edit form', function (array $change, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'prefix' => 'TAKEN']);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme', 'prefix' => 'ACME', 'email' => 'hello@acme.test', 'website' => null]);

    actingAs($user)
        ->patch(route('customers.patch', $customer->id), $change)
        ->assertSessionHasErrors($field);

    expect($customer->fresh())
        ->name->toBe('Acme')
        ->prefix->toBe('ACME')
        ->email->toBe('hello@acme.test')
        ->website->toBeNull();
})->with([
    'no name' => [['name' => ''], 'name'],
    'an email that is not one' => [['email' => 'nope'], 'email'],
    'a website without https://' => [['website' => 'acme.test'], 'website'],
    "another customer's prefix, in any case" => [['prefix' => 'taken'], 'prefix'],
    'a tax ID with nothing to call it' => [['tax_id' => '12 345 678 901'], 'tax_id_label'],
]);

it('sets one custom field value, leaving the others as they are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $kept = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->create(['team_id' => $teamId]);
    $set = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->select(['Gold', 'Silver'])->create(['team_id' => $teamId, 'name' => 'Tier']);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Acme', 'custom_fields' => [$kept->id => 'kept']]);

    actingAs($user)
        ->patch(route('customers.patch', $customer->id), ['custom_fields' => [$set->id => 'nope']])
        ->assertSessionHasErrors(["custom_fields.{$set->id}" => 'The selected Tier is invalid.']);

    actingAs($user)
        ->patch(route('customers.patch', $customer->id), ['custom_fields' => [$set->id => $set->options[0]['id']]])
        ->assertSessionHasNoErrors();

    expect($customer->fresh())
        ->name->toBe('Acme')
        ->custom_fields->toEqual([$kept->id => 'kept', $set->id => $set->options[0]['id']]);
});

it("returns not found for another team's customer", function (): void {
    $other = CustomerEloquentModel::factory()->create(['name' => 'Theirs']);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->patch(route('customers.patch', $other->id), ['name' => 'Mine'])
        ->assertNotFound();

    expect($other->fresh()->name)->toBe('Theirs');
});

it('forbids someone an access rule stops from updating customers', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['customer'], 'actions' => ['update']]);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Acme']);

    actingAs($member)
        ->patch(route('customers.patch', $customer->id), ['name' => 'Renamed'])
        ->assertForbidden();

    expect($customer->fresh()->name)->toBe('Acme');
});

it('requires authentication', function (): void {
    $customer = CustomerEloquentModel::factory()->create(['name' => 'Acme']);

    patch(route('customers.patch', $customer->id), ['name' => 'Renamed'])->assertRedirect(route('login'));

    expect($customer->fresh()->name)->toBe('Acme');
});
