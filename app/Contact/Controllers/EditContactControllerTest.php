<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("opens the contact's sheet on its company's Contacts tab", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);

    actingAs($user)
        ->get(route('contacts.edit', $contact->id))
        ->assertRedirectToRoute('customers.contacts', [$customer->id, 'contact' => $contact->id]);
});

it("returns not found for another team's contact", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('contacts.edit', ContactEloquentModel::factory()->create()->id))
        ->assertNotFound();
});
