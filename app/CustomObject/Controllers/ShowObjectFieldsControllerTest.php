<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("shows a built-in object's own fields and the team's custom fields on it, in order, archived ones included", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    CustomFieldEloquentModel::factory()->archived()->create(['team_id' => $teamId, 'name' => 'Old', 'position' => 1]);
    CustomFieldEloquentModel::factory()->select(['Gold'])->create(['team_id' => $teamId, 'name' => 'Tier', 'position' => 0]);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->create(['team_id' => $teamId]);
    CustomFieldEloquentModel::factory()->create();
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'name_plural' => 'Vehicles']);

    actingAs($owner)
        ->get(route('custom-objects.fields', 'ticket'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/object-fields')
            ->where('object', ['key' => 'ticket', 'name' => 'Ticket', 'label' => 'Tickets', 'description' => null, 'icon' => 'ticket', 'hue' => null, 'is_standard' => true, 'records_url' => route('tickets.index')])
            ->where('current', 'ticket')
            ->where('currentObject', null)
            ->where('builtInFields.0', ['name' => 'Title', 'type' => 'Text', 'links_to' => null])
            ->where('builtInFields.6', ['name' => 'Company', 'type' => 'Company', 'links_to' => 'customer'])
            ->where('types.4', ['value' => 'select', 'label' => 'Select', 'has_options' => true])
            ->where('relations.1', ['value' => 'customer', 'label' => 'A company'])
            ->where('objects', [['value' => $vehicles->id, 'label' => 'Vehicles']])
            ->has('fields', 2)
            ->where('fields.0.name', 'Tier')
            ->where('fields.0.options.0.name', 'Gold')
            ->where('fields.0.is_archived', false)
            ->where('fields.1.name', 'Old')
            ->where('fields.1.is_archived', true),
        );
});

it("shows a custom object's fields, whose only built-in field is its name", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Vehicle', 'name_plural' => 'Vehicles', 'description' => 'The fleet', 'icon' => 'truck', 'hue' => 120]);
    CustomFieldEloquentModel::factory()->forObject($vehicles)->create(['name' => 'Plate']);
    CustomFieldEloquentModel::factory()->forObject(CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'position' => 1]))->create();
    CustomFieldEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($owner)
        ->get(route('custom-objects.fields', $vehicles->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('object', ['key' => $vehicles->id, 'name' => 'Vehicle', 'label' => 'Vehicles', 'description' => 'The fleet', 'icon' => 'truck', 'hue' => 120, 'is_standard' => false, 'records_url' => route('records.index', $vehicles->id)])
            ->where('current', 'record')
            ->where('currentObject', $vehicles->id)
            ->where('builtInFields', [['name' => 'Name', 'type' => 'Text', 'links_to' => null]])
            ->has('fields', 1)
            ->where('fields.0.name', 'Plate'),
        );
});

it('lists the other ends of the links that point at the object, each with its field, leaving out links on archived objects', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'name_plural' => 'Vehicles', 'icon' => 'truck', 'hue' => 120]);
    $archived = CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $teamId]);
    $driver = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Contact)->create(['name' => 'Driver', 'position' => 0]);
    CustomFieldEloquentModel::factory()->forObject($archived)->linkingTo(CustomFieldRelationEnum::Contact)->create();
    $keeper = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Asset)->linkingTo(CustomFieldRelationEnum::Contact)->archived()->create(['team_id' => $teamId, 'name' => 'Keeper', 'inverse_name' => 'Kept assets', 'inverse_icon' => 'box', 'position' => 1]);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Asset)->linkingTo(CustomFieldRelationEnum::Contact)->create();

    actingAs($owner)
        ->get(route('custom-objects.fields', 'contact'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('incomingLinks', 4)
            ->where('incomingLinks.0', ['object' => 'ticket', 'field' => 'Contact', 'name' => 'Tickets', 'icon' => null, 'is_standard' => true, 'custom_field' => null, 'junction_options' => []])
            ->where('incomingLinks.1', ['object' => 'deal', 'field' => 'Contact', 'name' => 'Deals', 'icon' => null, 'is_standard' => true, 'custom_field' => null, 'junction_options' => []])
            ->where('incomingLinks.2', fn (mixed $link): bool => collect($link)->except('custom_field', 'junction_options')->all() === ['object' => $vehicles->id, 'field' => 'Driver', 'name' => 'Vehicles', 'icon' => null, 'is_standard' => false])
            ->where('incomingLinks.2.custom_field.id', $driver->id)
            ->where('incomingLinks.2.custom_field.is_archived', false)
            ->where('incomingLinks.3', fn (mixed $link): bool => collect($link)->except('custom_field', 'junction_options')->all() === ['object' => 'asset', 'field' => 'Keeper', 'name' => 'Kept assets', 'icon' => 'box', 'is_standard' => false])
            ->where('incomingLinks.3.custom_field.id', $keeper->id)
            ->where('incomingLinks.3.custom_field.is_archived', true)
            ->where('relationTypes', [['value' => 'belongs_to', 'label' => 'Belongs to'], ['value' => 'has_many', 'label' => 'Has many']])
            ->has('catalog', 14)
            ->where('catalog.0', ['key' => 'ticket', 'label' => 'Tickets', 'icon' => 'ticket', 'hue' => null])
            ->where('catalog.13', ['key' => $vehicles->id, 'label' => 'Vehicles', 'icon' => 'truck', 'hue' => 120]),
        );
});

it("offers the other links on a junction object for a link's end to skip through to", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $assignments = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $company = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Customer)->create(['name' => 'Company', 'position' => 0]);
    $driver = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Contact)->create(['name' => 'Driver', 'position' => 1]);
    CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Member)->create(['position' => 2]);
    CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Asset)->archived()->create(['position' => 3]);
    CustomFieldEloquentModel::factory()->forObject($assignments)->create(['position' => 4]);
    $company->update(['junction_field_id' => $driver->id]);

    actingAs($owner)
        ->get(route('custom-objects.fields', 'customer'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('incomingLinks.6.custom_field.id', $company->id)
            ->where('incomingLinks.6.name', 'Contacts')
            ->where('incomingLinks.6.custom_field.junction_field_id', $driver->id)
            ->where('incomingLinks.6.junction_options', [['value' => $driver->id, 'label' => 'Driver → Contacts', 'object' => 'contact']]),
        );
});

it("finds no fields page for an archived object, another team's, or an unknown kind", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $archived = CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $owner->current_team_id]);
    $foreign = CustomObjectEloquentModel::factory()->create();

    actingAs($owner)->get(route('custom-objects.fields', $archived->id))->assertNotFound();
    actingAs($owner)->get(route('custom-objects.fields', $foreign->id))->assertNotFound();
    actingAs($owner)->get(route('custom-objects.fields', 'payment'))->assertNotFound();
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)->get(route('custom-objects.fields', 'ticket'))->assertForbidden();
});

it('lists a link to several kinds of record on each of them, under what its end there is called', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $about = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->alsoLinkingTo(CustomFieldRelationEnum::Asset, 'Faults')
        ->create(['team_id' => $owner->current_team_id, 'name' => 'About', 'inverse_name' => 'Tickets about it']);

    actingAs($owner)
        ->get(route('custom-objects.fields', 'asset'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('incomingLinks', 1)
            ->where('incomingLinks.0.name', 'Faults')
            ->where('incomingLinks.0.object', 'ticket')
            ->where('incomingLinks.0.custom_field.id', $about->id)
            ->where('incomingLinks.0.custom_field.destinations.1', ['key' => 'asset', 'relation' => 'asset', 'relation_object_id' => null, 'inverse_name' => 'Faults', 'inverse_icon' => null]),
        );
});

it('loads what the preview of a new link shows after the page: every object a link can lead to, each with one of its records', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Jane Doe']);
    $team = ['team_id' => $owner->current_team_id];
    CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    CustomerEloquentModel::factory()->create(['name' => 'Aardvark']);
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name' => 'Vehicle', 'name_plural' => 'Vehicles', 'icon' => 'truck', 'hue' => 120]);
    RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van']);
    CustomObjectEloquentModel::factory()->archived()->create($team);

    actingAs($owner)
        ->get(route('custom-objects.fields', 'ticket'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('linkPreview')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('linkPreview.objects.0', ['key' => 'ticket', 'label' => 'Tickets', 'name' => 'Ticket', 'icon' => 'ticket', 'hue' => null, 'is_standard' => true, 'sample' => null])
                ->where('linkPreview.objects.1', ['key' => 'customer', 'label' => 'Companies', 'name' => 'Company', 'icon' => 'building', 'hue' => null, 'is_standard' => true, 'sample' => 'Acme'])
                ->where('linkPreview.objects', fn (mixed $objects): bool => collect($objects)->last() === ['key' => $vehicles->id, 'label' => 'Vehicles', 'name' => 'Vehicle', 'icon' => 'truck', 'hue' => 120, 'is_standard' => false, 'sample' => 'Van'])
                ->where('linkPreview.member_sample', 'Jane Doe'),
            ),
        );
});

it('previews a new link with no record the person may not see', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Admin)->create();
    ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::StrictlyConfidential)->create(['team_id' => $owner->current_team_id, 'title' => 'Takeover']);

    actingAs($admin)
        ->get(route('custom-objects.fields', 'ticket'))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('linkPreview.objects', fn (mixed $objects): bool => collect($objects)->firstWhere('key', 'article')['sample'] === null),
            ),
        );
});
