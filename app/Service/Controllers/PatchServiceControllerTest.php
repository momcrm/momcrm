<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\Location\LocationEloquentModel;
use App\Service\ServiceEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

it('changes only the fields sent and goes back to the page', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $service = ServiceEloquentModel::factory()->create([
        'team_id' => $user->current_team_id,
        'customer_id' => $customer->id,
        'name' => 'Backup',
        'short_name' => 'backup',
        'quantity' => 2,
        'note' => 'Nightly',
        'auto_renew' => false,
    ]);

    actingAs($user)
        ->from(route('customers.services', $customer->id))
        ->patch(route('services.patch', $service->id), ['quantity' => 5, 'auto_renew' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('customers.services', $customer->id);

    expect($service->fresh())
        ->name->toBe('Backup')
        ->short_name->toBe('backup')
        ->note->toBe('Nightly')
        ->quantity->toBe(5)
        ->auto_renew->toBeTrue();
});

it('makes a short name from the name when it is cleared', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $service = ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Web Hosting', 'short_name' => 'old']);

    actingAs($user)
        ->patch(route('services.patch', $service->id), ['short_name' => null])
        ->assertSessionHasNoErrors();

    expect($service->fresh()->short_name)->toBe('web-hosting');
});

it("moves a service to another of its company's locations, never another company's", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $office = LocationEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);
    $elsewhere = LocationEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $service = ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);

    actingAs($user)
        ->patch(route('services.patch', $service->id), ['location_id' => $elsewhere->id])
        ->assertSessionHasErrors('location_id');

    actingAs($user)
        ->patch(route('services.patch', $service->id), ['location_id' => $office->id])
        ->assertSessionHasNoErrors();

    expect($service->fresh()->location_id)->toBe($office->id);
});

it('checks a change with the rules of the settings form', function (array $change, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'short_name' => 'taken']);
    $service = ServiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'name' => 'Backup', 'billing_starts_on' => '2026-06-01']);

    actingAs($user)
        ->patch(route('services.patch', $service->id), $change)
        ->assertSessionHasErrors($field);

    expect($service->fresh()->name)->toBe('Backup');
})->with([
    'no name' => [['name' => ''], 'name'],
    'a short name another service has' => [['short_name' => 'taken'], 'short_name'],
    'no quantity' => [['quantity' => null], 'quantity'],
    'expiring before billing starts' => [['ends_on' => '2026-05-01'], 'ends_on'],
]);

it('sets one custom field value, leaving the others as they are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $kept = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Service)->create(['team_id' => $teamId]);
    $set = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Service)->select(['Gold', 'Silver'])->create(['team_id' => $teamId, 'name' => 'Tier']);
    $service = ServiceEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Backup', 'custom_fields' => [$kept->id => 'kept']]);

    actingAs($user)
        ->patch(route('services.patch', $service->id), ['custom_fields' => [$set->id => 'nope']])
        ->assertSessionHasErrors(["custom_fields.{$set->id}" => 'The selected Tier is invalid.']);

    actingAs($user)
        ->patch(route('services.patch', $service->id), ['custom_fields' => [$set->id => $set->options[0]['id']]])
        ->assertSessionHasNoErrors();

    expect($service->fresh())
        ->name->toBe('Backup')
        ->custom_fields->toEqual([$kept->id => 'kept', $set->id => $set->options[0]['id']]);
});

it("returns not found for another team's service", function (): void {
    $other = ServiceEloquentModel::factory()->create(['name' => 'Theirs']);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->patch(route('services.patch', $other->id), ['name' => 'Mine'])
        ->assertNotFound();

    expect($other->fresh()->name)->toBe('Theirs');
});

it('forbids someone an access rule stops from updating services', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['service'], 'actions' => ['update']]);
    $service = ServiceEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Backup']);

    actingAs($member)
        ->patch(route('services.patch', $service->id), ['name' => 'Renamed'])
        ->assertForbidden();

    expect($service->fresh()->name)->toBe('Backup');
});

it('requires authentication', function (): void {
    $service = ServiceEloquentModel::factory()->create(['name' => 'Backup']);

    patch(route('services.patch', $service->id), ['name' => 'Renamed'])->assertRedirect(route('login'));

    expect($service->fresh()->name)->toBe('Backup');
});
