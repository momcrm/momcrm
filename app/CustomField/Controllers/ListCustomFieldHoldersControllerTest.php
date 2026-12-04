<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('lists the tickets a link on tickets could be set on, matching the search, to any member who may see them', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $member = UserEloquentModel::factory()->inTeam($teamId)->create();
    $field = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create(['team_id' => $teamId]);
    $secret = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'visibility' => 'restricted']);
    $laptop = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'number' => 4, 'title' => 'Laptop repair']);
    TicketEloquentModel::factory()->create(['team_id' => $teamId, 'number' => 5, 'title' => 'Printer jam']);
    TicketEloquentModel::factory()->create(['team_id' => $teamId, 'number' => 6, 'title' => 'Secret laptop', 'project_id' => $secret->id]);
    TicketEloquentModel::factory()->create(['title' => 'Other laptop']);

    actingAs($member)
        ->getJson(route('custom-fields.holders', ['customField' => $field->id, 'search' => 'laptop']))
        ->assertOk()
        ->assertExactJson(['records' => [['value' => $laptop->id, 'label' => '#4 Laptop repair']]]);
});

it("lists the records of the custom object a link is on, and not another object's", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $licences = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $field = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Customer)->create();
    $van = RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van']);
    RecordEloquentModel::factory()->of($licences)->create(['name' => 'Van licence']);

    actingAs($owner)
        ->getJson(route('custom-fields.holders', $field->id))
        ->assertExactJson(['records' => [['value' => $van->id, 'label' => 'Van']]]);
});

it('lists what the far link points at when the link is on a junction object', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $assignments = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $driver = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Contact)->create();
    $company = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Customer)->create(['junction_field_id' => $driver->id]);
    $sam = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $teamId])->id, 'first_name' => 'Sam', 'last_name' => 'Lee']);
    RecordEloquentModel::factory()->of($assignments)->create(['name' => 'Sam at Acme']);

    actingAs($owner)
        ->getJson(route('custom-fields.holders', ['customField' => $company->id, 'search' => 'sam']))
        ->assertExactJson(['records' => [['value' => $sam->id, 'label' => 'Sam Lee']]]);
});

it("is not found for a field that is not a link, is archived or is another team's", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $text = CustomFieldEloquentModel::factory()->create($team);
    $archived = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->archived()->create($team);
    $foreign = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create();

    actingAs($owner)->getJson(route('custom-fields.holders', $text->id))->assertNotFound();
    actingAs($owner)->getJson(route('custom-fields.holders', $archived->id))->assertNotFound();
    actingAs($owner)->getJson(route('custom-fields.holders', $foreign->id))->assertNotFound();
});
