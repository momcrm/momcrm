<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("opens the contact's sheet on the Contacts page", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->get(route('contacts.edit', $contact->id))
        ->assertRedirectToRoute('contacts.index', ['contact' => $contact->id]);
});

it("returns not found for another team's contact", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('contacts.edit', ContactEloquentModel::factory()->create()->id))
        ->assertNotFound();
});
