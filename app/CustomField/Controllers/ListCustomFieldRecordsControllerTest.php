<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\Asset\AssetEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Contract\ContractEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\Location\LocationEloquentModel;
use App\Milestone\MilestoneEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\Service\ServiceEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it("lists the team's customers matching the search, by name, to any member", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $member = UserEloquentModel::factory()->inTeam($teamId)->create();
    $field = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create(['team_id' => $teamId]);
    $zenith = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Zenith Legal']);
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Acme Legal']);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Bakery']);
    CustomerEloquentModel::factory()->create(['name' => 'Other Legal']);

    actingAs($member)
        ->getJson(route('custom-fields.records', ['customField' => $field->id, 'search' => 'legal']))
        ->assertOk()
        ->assertExactJson(['records' => [
            ['value' => $acme->id, 'label' => 'Acme Legal'],
            ['value' => $zenith->id, 'label' => 'Zenith Legal'],
        ]]);
});

it('lists team members and contacts by their names', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Olive Owner']);
    $teamId = $owner->current_team_id;
    UserEloquentModel::factory()->create(['name' => 'Olive Outsider']);
    $members = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Member)->create(['team_id' => $teamId]);
    $contacts = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Contact)->create(['team_id' => $teamId]);
    $contact = ContactEloquentModel::factory()->create([
        'team_id' => $teamId,
        'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $teamId])->id,
        'first_name' => 'Sam',
        'last_name' => 'Lee',
    ]);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $members->id, 'search' => 'olive']))
        ->assertExactJson(['records' => [['value' => $owner->id, 'label' => 'Olive Owner']]]);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $contacts->id, 'search' => 'lee']))
        ->assertExactJson(['records' => [['value' => $contact->id, 'label' => 'Sam Lee']]]);
});

it("finds no records for a field that is not a record link, or is another team's", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $text = CustomFieldEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $foreign = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create();

    actingAs($owner)->getJson(route('custom-fields.records', $text->id))->assertNotFound();
    actingAs($owner)->getJson(route('custom-fields.records', $foreign->id))->assertNotFound();
});

it("lists the records of the custom object a field links to, and no other object's", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $field = CustomFieldEloquentModel::factory()->linkingToObject($vehicles)->create(['team_id' => $teamId]);
    $van = RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van']);
    RecordEloquentModel::factory()->of(CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]))->create(['name' => 'Van licence']);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $field->id, 'search' => 'van']))
        ->assertExactJson(['records' => [['value' => $van->id, 'label' => 'Van']]]);
});

it('lists tickets by title or number, newest first, and projects by name', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $tickets = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Ticket)->create($team);
    $projects = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Project)->create($team);
    $old = TicketEloquentModel::factory()->create([...$team, 'number' => 7, 'title' => 'Printer offline']);
    $new = TicketEloquentModel::factory()->create([...$team, 'number' => 12, 'title' => 'Printer jam']);
    TicketEloquentModel::factory()->create([...$team, 'number' => 13, 'title' => 'Slow laptop']);
    $refit = ProjectEloquentModel::factory()->create([...$team, 'name' => 'Office refit']);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $tickets->id, 'search' => 'printer']))
        ->assertExactJson(['records' => [
            ['value' => $new->id, 'label' => '#12 Printer jam'],
            ['value' => $old->id, 'label' => '#7 Printer offline'],
        ]]);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $tickets->id, 'search' => '#7']))
        ->assertExactJson(['records' => [['value' => $old->id, 'label' => '#7 Printer offline']]]);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $projects->id, 'search' => 'refit']))
        ->assertExactJson(['records' => [['value' => $refit->id, 'label' => 'Office refit']]]);
});

it('offers tickets and projects in a members-only project only to its members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $outsider = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $insider = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $tickets = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Ticket)->create($team);
    $projects = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Project)->create($team);
    $secret = ProjectEloquentModel::factory()->create([...$team, 'name' => 'Merger', 'visibility' => 'restricted']);
    $secret->members()->attach($insider->id);
    $ticket = TicketEloquentModel::factory()->create([...$team, 'project_id' => $secret->id, 'number' => 3, 'title' => 'Due diligence']);

    actingAs($outsider)->getJson(route('custom-fields.records', $tickets->id))->assertExactJson(['records' => []]);
    actingAs($outsider)->getJson(route('custom-fields.records', $projects->id))->assertExactJson(['records' => []]);
    actingAs($insider)->getJson(route('custom-fields.records', $tickets->id))->assertExactJson(['records' => [['value' => $ticket->id, 'label' => '#3 Due diligence']]]);
    actingAs($insider)->getJson(route('custom-fields.records', $projects->id))->assertExactJson(['records' => [['value' => $secret->id, 'label' => 'Merger']]]);
});

it("lists the team's assets, locations and services by name", function (CustomFieldRelationEnum $kind, string $model): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $field = CustomFieldEloquentModel::factory()->linkingTo($kind)->create($team);
    $mine = $model::factory()->create([...$team, 'customer_id' => CustomerEloquentModel::factory()->create($team)->id, 'name' => 'Harbour one']);
    $model::factory()->create(['name' => 'Harbour elsewhere']);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $field->id, 'search' => 'harbour']))
        ->assertExactJson(['records' => [['value' => $mine->id, 'label' => 'Harbour one']]]);
})->with([
    'assets' => [CustomFieldRelationEnum::Asset, AssetEloquentModel::class],
    'locations' => [CustomFieldRelationEnum::Location, LocationEloquentModel::class],
    'services' => [CustomFieldRelationEnum::Service, ServiceEloquentModel::class],
]);

it('lists contracts by title and invoices by number', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $customer = CustomerEloquentModel::factory()->create($team);
    $contracts = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Contract)->create($team);
    $invoices = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Invoice)->create($team);
    $contract = ContractEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'title' => 'Managed services']);
    $old = InvoiceEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'number' => 7]);
    $new = InvoiceEloquentModel::factory()->create([...$team, 'customer_id' => $customer->id, 'number' => 42]);

    actingAs($owner)->getJson(route('custom-fields.records', ['customField' => $contracts->id, 'search' => 'managed']))
        ->assertExactJson(['records' => [['value' => $contract->id, 'label' => 'Managed services']]]);
    actingAs($owner)->getJson(route('custom-fields.records', $invoices->id))
        ->assertExactJson(['records' => [['value' => $new->id, 'label' => 'INV-0042'], ['value' => $old->id, 'label' => 'INV-0007']]]);
    actingAs($owner)->getJson(route('custom-fields.records', ['customField' => $invoices->id, 'search' => 'INV-0007']))
        ->assertExactJson(['records' => [['value' => $old->id, 'label' => 'INV-0007']]]);
    actingAs($owner)->getJson(route('custom-fields.records', ['customField' => $invoices->id, 'search' => 'acme']))
        ->assertExactJson(['records' => []]);
});

it("offers a project's milestones only to those who can see the project", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $outsider = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $field = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Milestone)->create($team);
    $secret = ProjectEloquentModel::factory()->create([...$team, 'visibility' => 'restricted']);
    $secret->members()->attach($owner->id);
    $milestone = MilestoneEloquentModel::factory()->create([...$team, 'project_id' => $secret->id, 'name' => 'Go live']);

    actingAs($owner)->getJson(route('custom-fields.records', $field->id))->assertExactJson(['records' => [['value' => $milestone->id, 'label' => 'Go live']]]);
    actingAs($outsider)->getJson(route('custom-fields.records', $field->id))->assertExactJson(['records' => []]);
});

it("offers articles by title: only the ones the person's role may read, and none that are archived", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $field = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Article)->create($team);
    $router = ArticleEloquentModel::factory()->create([...$team, 'title' => 'Reset a router']);
    $payroll = ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::Confidential)->create([...$team, 'title' => 'Payroll run']);
    ArticleEloquentModel::factory()->archived()->create([...$team, 'title' => 'Reset a fax machine']);
    ArticleEloquentModel::factory()->create(['title' => 'Reset a modem']);

    actingAs($owner)->getJson(route('custom-fields.records', $field->id))
        ->assertExactJson(['records' => [['value' => $payroll->id, 'label' => 'Payroll run'], ['value' => $router->id, 'label' => 'Reset a router']]]);
    actingAs($owner)->getJson(route('custom-fields.records', ['customField' => $field->id, 'search' => 'reset']))
        ->assertExactJson(['records' => [['value' => $router->id, 'label' => 'Reset a router']]]);
    actingAs($member)->getJson(route('custom-fields.records', $field->id))
        ->assertExactJson(['records' => [['value' => $router->id, 'label' => 'Reset a router']]]);
});

it('lists some of each kind of record a link to several kinds can point at, saying which kind each is', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $team = ['team_id' => $teamId];
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name_plural' => 'Vehicles']);
    $archived = CustomObjectEloquentModel::factory()->archived()->create($team);
    $field = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)
        ->alsoLinkingTo(CustomFieldRelationEnum::Contact)
        ->alsoLinkingTo(CustomFieldRelationEnum::Record, object: $vehicles)
        ->alsoLinkingTo(CustomFieldRelationEnum::Record, object: $archived)
        ->create($team);
    $acme = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Vantage IT']);
    $sam = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $acme->id, 'first_name' => 'Sam', 'last_name' => 'Van']);
    $van = RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'White van']);
    RecordEloquentModel::factory()->of($archived)->create(['name' => 'Old van']);
    RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Truck']);

    actingAs($owner)
        ->getJson(route('custom-fields.records', ['customField' => $field->id, 'search' => 'van']))
        ->assertExactJson(['records' => [
            ['value' => $acme->id, 'label' => 'Vantage IT', 'group' => 'Companies'],
            ['value' => $sam->id, 'label' => 'Sam Van', 'group' => 'Contacts'],
            ['value' => $van->id, 'label' => 'White van', 'group' => 'Vehicles'],
        ]]);
});
