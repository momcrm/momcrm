<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("lists the customer's contacts, main contact first", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    ContactEloquentModel::factory()->create([...$ours, 'first_name' => 'Amy']);
    ContactEloquentModel::factory()->create([...$ours, 'first_name' => 'Zed', 'is_primary' => true]);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Elsewhere']);

    actingAs($user)
        ->get(route('customers.contacts', $customer->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/workspace/contacts')
            ->has('contacts.data', 2)
            ->where('contacts.data.0.first_name', 'Zed')
            ->where('contacts.data.1.first_name', 'Amy')
            ->where('contacts.data.0.can.update', true)
            ->where('filters.sort', 'is_primary')
            ->where('filters.direction', 'desc'),
        );
});

it("searches and sorts only the customer's contacts", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme']);
    $ours = ['team_id' => $user->current_team_id, 'customer_id' => $customer->id];
    ContactEloquentModel::factory()->create([...$ours, 'first_name' => 'Sam', 'last_name' => 'Able']);
    ContactEloquentModel::factory()->create([...$ours, 'first_name' => 'Sam', 'last_name' => 'Zane', 'is_primary' => true]);
    ContactEloquentModel::factory()->create([...$ours, 'first_name' => 'Kim', 'last_name' => 'Moss', 'email' => 'kim@acme.test']);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Sam']);

    actingAs($user)
        ->get(route('customers.contacts', [$customer->id, 'search' => 'sam', 'sort' => 'name', 'direction' => 'asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('contacts.data', 2)
            ->where('contacts.data.0.last_name', 'Able')
            ->where('contacts.data.1.last_name', 'Zane')
            ->where('filters.search', 'sam'),
        );
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('customers.contacts', CustomerEloquentModel::factory()->create()->id))
        ->assertNotFound();
});

it('opens a contact with what may be done with them and the companies they may move to', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    CustomerEloquentModel::factory()->create([...$team, 'name' => 'Globex']);
    $contact = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'first_name' => 'Sam']);

    actingAs($user)
        ->get(route('customers.contacts', [$customer->id, 'contact' => $contact->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('opened.contact.id', $contact->id)
            ->where('opened.contact.first_name', 'Sam')
            ->where('opened.can.update', true)
            ->has('opened.customers', 2)
            ->has('opened.dates.created_at'),
        );
});

it('sends the contact its custom field values, the names they link to, and what links to it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    $employer = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $contact = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'custom_fields' => [$employer->id => $customer->id]]);
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name_plural' => 'Vehicles']);
    $link = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Contact)->create(['name' => 'Driver']);
    RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van', 'custom_fields' => [$link->id => $contact->id]]);

    actingAs($user)
        ->get(route('customers.contacts', [$customer->id, 'contact' => $contact->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where("opened.contact.custom_fields.{$employer->id}", $customer->id)
            ->where('customFieldLabels', [$customer->id => 'Acme'])
            ->where('opened.linkedRecords.0.source', 'Vehicles')
            ->where('opened.linkedRecords.0.field', 'Driver')
            ->where('opened.linkedRecords.0.records.0.title', 'Van'),
        );
});

it('returns not found for a contact of another company', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create($team);
    $contact = ContactEloquentModel::factory()->create([...$team, 'customer_id' => CustomerEloquentModel::factory()->create($team)->id]);

    actingAs($user)
        ->get(route('customers.contacts', [$customer->id, 'contact' => $contact->id]))
        ->assertNotFound();
});
