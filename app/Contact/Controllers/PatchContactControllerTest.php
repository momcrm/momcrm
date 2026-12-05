<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

it('changes only the fields sent and goes back to the page', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $contact = ContactEloquentModel::factory()->create([
        'team_id' => $user->current_team_id,
        'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id])->id,
        'first_name' => 'Sam',
        'last_name' => 'Lee',
        'email' => 'sam@acme.test',
        'position' => 'Office manager',
        'receives_invoices' => true,
    ]);

    actingAs($user)
        ->from(route('contacts.index'))
        ->patch(route('contacts.patch', $contact->id), ['mobile_phone' => '0400 000 000', 'portal_access' => true])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('contacts.index');

    expect($contact->fresh())
        ->first_name->toBe('Sam')
        ->last_name->toBe('Lee')
        ->email->toBe('sam@acme.test')
        ->position->toBe('Office manager')
        ->receives_invoices->toBeTrue()
        ->mobile_phone->toBe('0400 000 000')
        ->portal_access->toBeTrue();
});

it('clears a field sent empty', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'email' => 'sam@acme.test']);

    actingAs($user)
        ->patch(route('contacts.patch', $contact->id), ['email' => null])
        ->assertSessionHasNoErrors();

    expect($contact->fresh()->email)->toBeNull();
});

it("moves a contact to another of the team's companies, and sets a portal role", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $billing = FindChoice::byNameForTeam((string) $teamId, ChoiceListEnum::ContactRole, 'Billing')->getId()->toString();
    $contact = ContactEloquentModel::factory()->create(['team_id' => $teamId]);
    $other = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($user)
        ->patch(route('contacts.patch', $contact->id), ['customer_id' => $other->id, 'contact_role_id' => $billing])
        ->assertSessionHasNoErrors();

    expect($contact->fresh())
        ->customer_id->toBe($other->id)
        ->contact_role_id->toBe($billing);
});

it("makes a contact their company's only primary contact", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $was = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'is_primary' => true]);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);

    actingAs($user)
        ->patch(route('contacts.patch', $contact->id), ['is_primary' => true])
        ->assertSessionHasNoErrors();

    expect($contact->fresh()->is_primary)->toBeTrue()
        ->and($was->fresh()->is_primary)->toBeFalse();
});

it('checks a change with the rules of the edit form', function (Closure $change, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'first_name' => 'Sam', 'email' => 'sam@acme.test', 'contact_role_id' => null]);

    actingAs($user)
        ->patch(route('contacts.patch', $contact->id), $change((string) $user->current_team_id))
        ->assertSessionHasErrors($field);

    expect($contact->fresh())
        ->first_name->toBe('Sam')
        ->email->toBe('sam@acme.test')
        ->customer_id->toBe($customer->id)
        ->contact_role_id->toBeNull();
})->with([
    'no first name' => [fn (): array => ['first_name' => ''], 'first_name'],
    'an email that is not one' => [fn (): array => ['email' => 'nope'], 'email'],
    "another team's company" => [fn (): array => ['customer_id' => CustomerEloquentModel::factory()->create()->id], 'customer_id'],
    "another list's choice as a role" => [fn (string $teamId): array => ['contact_role_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::Label, 'Billing')->getId()->toString()], 'contact_role_id'],
]);

it('sets one custom field value, leaving the others as they are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $kept = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->create(['team_id' => $teamId]);
    $set = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->select(['Email', 'Phone'])->create(['team_id' => $teamId, 'name' => 'Prefers']);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customer->id, 'first_name' => 'Sam', 'custom_fields' => [$kept->id => 'kept']]);

    actingAs($user)
        ->patch(route('contacts.patch', $contact->id), ['custom_fields' => [$set->id => 'nope']])
        ->assertSessionHasErrors(["custom_fields.{$set->id}" => 'The selected Prefers is invalid.']);

    actingAs($user)
        ->patch(route('contacts.patch', $contact->id), ['custom_fields' => [$set->id => $set->options[0]['id']]])
        ->assertSessionHasNoErrors();

    expect($contact->fresh())
        ->first_name->toBe('Sam')
        ->custom_fields->toEqual([$kept->id => 'kept', $set->id => $set->options[0]['id']]);
});

it("returns not found for another team's contact", function (): void {
    $other = ContactEloquentModel::factory()->create(['first_name' => 'Theirs']);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->patch(route('contacts.patch', $other->id), ['first_name' => 'Mine'])
        ->assertNotFound();

    expect($other->fresh()->first_name)->toBe('Theirs');
});

it('forbids someone an access rule stops from updating contacts', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['contact'], 'actions' => ['update']]);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'first_name' => 'Sam']);

    actingAs($member)
        ->patch(route('contacts.patch', $contact->id), ['first_name' => 'Renamed'])
        ->assertForbidden();

    expect($contact->fresh()->first_name)->toBe('Sam');
});

it('requires authentication', function (): void {
    $contact = ContactEloquentModel::factory()->create(['first_name' => 'Sam']);

    patch(route('contacts.patch', $contact->id), ['first_name' => 'Renamed'])->assertRedirect(route('login'));

    expect($contact->fresh()->first_name)->toBe('Sam');
});
