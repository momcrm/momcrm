<?php

declare(strict_types=1);

use App\CustomObject\CustomObjectEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('offers the owner every kind of field to add to a built-in object or one of their own', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name_plural' => 'Vehicles']);

    actingAs($owner)
        ->get(route('custom-objects.new-field', 'ticket'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/object-new-field')
            ->where('object.key', 'ticket')
            ->where('object.label', 'Tickets')
            ->where('types.0', ['value' => 'text', 'label' => 'Text', 'has_options' => false])
            ->where('types.4', ['value' => 'select', 'label' => 'Select', 'has_options' => true])
            ->where('types.6', ['value' => 'relation', 'label' => 'Record link', 'has_options' => false]),
        );

    actingAs($owner)
        ->get(route('custom-objects.new-field', $vehicles->id))
        ->assertInertia(fn (Assert $page) => $page->where('object.key', $vehicles->id)->where('object.label', 'Vehicles'));
});

it("finds nothing to add a field to for an archived object, another team's, or an unknown kind", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $archived = CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $owner->current_team_id]);
    $foreign = CustomObjectEloquentModel::factory()->create();

    actingAs($owner)->get(route('custom-objects.new-field', $archived->id))->assertNotFound();
    actingAs($owner)->get(route('custom-objects.new-field', $foreign->id))->assertNotFound();
    actingAs($owner)->get(route('custom-objects.new-field', 'payment'))->assertNotFound();
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)->get(route('custom-objects.new-field', 'ticket'))->assertForbidden();
});
