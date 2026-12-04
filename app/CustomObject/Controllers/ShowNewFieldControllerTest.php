<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\CustomObject\CustomObjectEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('sets up a record link with every object it can lead to, each with one of its records to preview', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Jane Doe']);
    $team = ['team_id' => $owner->current_team_id];
    CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    CustomerEloquentModel::factory()->create(['name' => 'Aardvark']);
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name' => 'Vehicle', 'name_plural' => 'Vehicles', 'icon' => 'truck', 'hue' => 120]);
    RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van']);
    CustomObjectEloquentModel::factory()->archived()->create($team);

    actingAs($owner)
        ->get(route('custom-objects.new-field.configure', ['object' => 'ticket', 'type' => 'relation']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/object-configure-field')
            ->where('object.key', 'ticket')
            ->where('current', 'ticket')
            ->where('currentObject', null)
            ->where('type', ['value' => 'relation', 'label' => 'Record link', 'has_options' => false])
            ->where('catalog.0', ['key' => 'ticket', 'label' => 'Tickets', 'name' => 'Ticket', 'icon' => 'ticket', 'hue' => null, 'is_standard' => true, 'sample' => null])
            ->where('catalog.1', ['key' => 'customer', 'label' => 'Companies', 'name' => 'Company', 'icon' => 'building', 'hue' => null, 'is_standard' => true, 'sample' => 'Acme'])
            ->where('catalog', fn (mixed $catalog): bool => collect($catalog)->last() === ['key' => $vehicles->id, 'label' => 'Vehicles', 'name' => 'Vehicle', 'icon' => 'truck', 'hue' => 120, 'is_standard' => false, 'sample' => 'Van'])
            ->where('memberSample', 'Jane Doe')
            ->where('relationTypes', [['value' => 'belongs_to', 'label' => 'Belongs to'], ['value' => 'has_many', 'label' => 'Has many']]),
        );
});

it('previews a link with no record the person may not see', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Admin)->create();
    ProjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Takeover', 'visibility' => 'restricted']);

    actingAs($admin)
        ->get(route('custom-objects.new-field.configure', ['object' => 'ticket', 'type' => 'relation']))
        ->assertInertia(fn (Assert $page) => $page->where('catalog.3.key', 'project')->where('catalog.3.sample', null));
});

it("sets up any other kind of field on one of the team's own objects, with no objects to link", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Vehicle']);

    actingAs($owner)
        ->get(route('custom-objects.new-field.configure', ['object' => $vehicles->id, 'type' => 'multi_select']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('object.name', 'Vehicle')
            ->where('current', 'record')
            ->where('currentObject', $vehicles->id)
            ->where('type', ['value' => 'multi_select', 'label' => 'Multi-select', 'has_options' => true])
            ->where('catalog', [])
            ->where('memberSample', null),
        );
});

it('goes back to choosing a kind of field when none, or an unknown one, is named', function (string $query): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->get(route('custom-objects.new-field.configure', 'ticket').$query)
        ->assertRedirectToRoute('custom-objects.new-field', 'ticket');
})->with(['', '?type=formula']);

it("finds nothing to set up for an archived object, another team's, or an unknown kind", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $archived = CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $owner->current_team_id]);
    $foreign = CustomObjectEloquentModel::factory()->create();

    actingAs($owner)->get(route('custom-objects.new-field.configure', ['object' => $archived->id, 'type' => 'text']))->assertNotFound();
    actingAs($owner)->get(route('custom-objects.new-field.configure', ['object' => $foreign->id, 'type' => 'text']))->assertNotFound();
    actingAs($owner)->get(route('custom-objects.new-field.configure', ['object' => 'payment', 'type' => 'text']))->assertNotFound();
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)->get(route('custom-objects.new-field.configure', ['object' => 'ticket', 'type' => 'text']))->assertForbidden();
});
