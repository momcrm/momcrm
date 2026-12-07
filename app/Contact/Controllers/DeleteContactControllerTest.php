<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertModelMissing;

it('deletes a contact', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->delete(route('contacts.destroy', $contact->id))
        ->assertRedirectToRoute('customers.contacts', $contact->customer_id);

    assertModelMissing($contact);
});

it('goes back to the Contacts page as it was, with no contact open, when deleted from there', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->from(route('contacts.index', ['search' => 'sam', 'contact' => $contact->id]))
        ->delete(route('contacts.destroy', $contact->id))
        ->assertRedirect(route('contacts.index', ['search' => 'sam']));
});

it("returns not found for another team's contact", function (): void {
    $other = ContactEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->delete(route('contacts.destroy', $other->id))
        ->assertNotFound();
});
