<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomField;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

it('finds what links to a customer from every kind of record, grouped by field', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $team = ['team_id' => $teamId];
    $acme = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    $other = CustomerEloquentModel::factory()->create($team);
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name_plural' => 'Vehicles']);
    $link = fn (CustomFieldTargetEnum $target, string $name, int $position) => CustomFieldEloquentModel::factory()
        ->on($target)->linkingTo(CustomFieldRelationEnum::Customer)->create([...$team, 'name' => $name, 'position' => $position]);

    $reseller = $link(CustomFieldTargetEnum::Ticket, 'Reseller', 0);
    $parent = $link(CustomFieldTargetEnum::Customer, 'Parent company', 1);
    $employer = $link(CustomFieldTargetEnum::Contact, 'Also works for', 2);
    $sponsor = $link(CustomFieldTargetEnum::Project, 'Sponsor', 3);
    $lessor = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Customer)->create(['name' => 'Lessor', 'position' => 4]);

    $ticket = TicketEloquentModel::factory()->create([...$team, 'customer_id' => $other->id, 'number' => 3, 'title' => 'Resold laptop', 'custom_fields' => [$reseller->id => $acme->id]]);
    TicketEloquentModel::factory()->create([...$team, 'customer_id' => $other->id, 'custom_fields' => [$reseller->id => $other->id]]);
    $child = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme Retail', 'custom_fields' => [$parent->id => $acme->id]]);
    $contact = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $other->id, 'first_name' => 'Sam', 'last_name' => 'Lee', 'custom_fields' => [$employer->id => $acme->id]]);
    $project = ProjectEloquentModel::factory()->create([...$team, 'name' => 'Refit', 'custom_fields' => [$sponsor->id => $acme->id]]);
    $van = RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van', 'custom_fields' => [$lessor->id => $acme->id]]);

    $groups = FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Customer, $acme->id);

    expect(array_map(fn (array $group): array => [$group['source'], $group['field'], $group['count'], array_column($group['records'], 'title'), array_column($group['records'], 'url')], $groups))->toBe([
        ['Tickets', 'Reseller', 1, ['#3 Resold laptop'], [route('tickets.show', $ticket->id)]],
        ['Companies', 'Parent company', 1, ['Acme Retail'], [route('customers.show', $child->id)]],
        ['Contacts', 'Also works for', 1, ['Sam Lee'], [route('contacts.edit', $contact->id)]],
        ['Projects', 'Sponsor', 1, ['Refit'], [route('projects.show', $project->id)]],
        ['Vehicles', 'Lessor', 1, ['Van'], [route('records.show', [$vehicles->id, $van->id])]],
    ]);
});

it('calls a group what the other end of its link is called, or after the kind of record until that is named', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $acme = CustomerEloquentModel::factory()->create($team);
    $reseller = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create([...$team, 'position' => 0, 'inverse_name' => 'Resold tickets', 'inverse_icon' => 'ticket']);
    $payer = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create([...$team, 'position' => 1]);
    TicketEloquentModel::factory()->create([...$team, 'custom_fields' => [$reseller->id => $acme->id, $payer->id => $acme->id]]);

    $groups = FindLinkedRecords::to($owner->current_team_id, $owner->id, CustomFieldRelationEnum::Customer, $acme->id);

    expect(array_map(fn (array $group): array => [$group['name'], $group['icon']], $groups))->toBe([['Resold tickets', 'ticket'], ['Tickets', null]]);
});

it("keeps links to another custom object's records apart", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $licences = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $van = RecordEloquentModel::factory()->of($vehicles)->create();
    $toVehicle = CustomFieldEloquentModel::factory()->linkingToObject($vehicles)->create(['team_id' => $teamId]);
    $toLicence = CustomFieldEloquentModel::factory()->linkingToObject($licences)->create(['team_id' => $teamId]);
    TicketEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [$toVehicle->id => $van->id]]);
    TicketEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [$toLicence->id => $van->id]]);

    expect(FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Record, $van->id, $vehicles->id))
        ->toHaveCount(1)
        ->{0}->key->toBe($toVehicle->id);
});

it('lists the newest few of many links and counts them all', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $field = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->linkingTo(CustomFieldRelationEnum::Customer)->create(['team_id' => $teamId]);
    CustomerEloquentModel::factory()->count(12)->create(['team_id' => $teamId, 'custom_fields' => [$field->id => $acme->id]]);

    $groups = FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Customer, $acme->id);

    expect($groups[0]['count'])->toBe(12)
        ->and($groups[0]['records'])->toHaveCount(FindLinkedRecords::PER_GROUP);
});

it("lists a link nothing comes through as an empty group, leaving out tickets in a members-only project someone isn't in, archived fields, archived objects and other teams", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $member = UserEloquentModel::factory()->inTeam($teamId)->create();
    $team = ['team_id' => $teamId];
    $acme = CustomerEloquentModel::factory()->create($team);
    $live = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $archivedField = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->archived()->create($team);
    $archivedObject = CustomObjectEloquentModel::factory()->archived()->create($team);
    $onArchivedObject = CustomFieldEloquentModel::factory()->forObject($archivedObject)->linkingTo(CustomFieldRelationEnum::Customer)->create();
    $foreign = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create();
    $secret = ProjectEloquentModel::factory()->create([...$team, 'visibility' => 'restricted']);

    TicketEloquentModel::factory()->create([...$team, 'project_id' => $secret->id, 'custom_fields' => [$live->id => $acme->id]]);
    TicketEloquentModel::factory()->create([...$team, 'custom_fields' => [$archivedField->id => $acme->id]]);
    RecordEloquentModel::factory()->of($archivedObject)->create(['custom_fields' => [$onArchivedObject->id => $acme->id]]);
    TicketEloquentModel::factory()->create(['custom_fields' => [$foreign->id => $acme->id]]);

    $groups = FindLinkedRecords::to($teamId, $member->id, CustomFieldRelationEnum::Customer, $acme->id);

    expect($groups)->toHaveCount(1)
        ->and($groups[0])->toMatchArray(['key' => $live->id, 'record_id' => $acme->id, 'count' => 0, 'records' => []]);
});

it('finds what links to a ticket and to a project', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $team = ['team_id' => $teamId];
    $vehicles = CustomObjectEloquentModel::factory()->create([...$team, 'name_plural' => 'Vehicles']);
    $ticket = TicketEloquentModel::factory()->create($team);
    $project = ProjectEloquentModel::factory()->create($team);
    $lastService = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Ticket)->create(['name' => 'Last service']);
    $programme = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->linkingTo(CustomFieldRelationEnum::Project)->create([...$team, 'name' => 'Programme']);
    RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van', 'custom_fields' => [$lastService->id => $ticket->id]]);
    CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme', 'custom_fields' => [$programme->id => $project->id]]);

    $toTicket = FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Ticket, $ticket->id);
    $toProject = FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Project, $project->id);

    expect([$toTicket[0]['source'], $toTicket[0]['field'], $toTicket[0]['records'][0]['title']])->toBe(['Vehicles', 'Last service', 'Van'])
        ->and([$toProject[0]['source'], $toProject[0]['field'], $toProject[0]['records'][0]['title']])->toBe(['Companies', 'Programme', 'Acme']);
});

it('lists what a record is linked to through a junction object, in place of the records in between', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $team = ['team_id' => $teamId];
    $acme = CustomerEloquentModel::factory()->create($team);
    $other = CustomerEloquentModel::factory()->create($team);
    $sam = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $other->id, 'first_name' => 'Sam', 'last_name' => 'Lee']);
    $kim = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $other->id, 'first_name' => 'Kim', 'last_name' => 'Roe']);
    $assignments = CustomObjectEloquentModel::factory()->create([...$team, 'name_plural' => 'Assignments']);
    $driver = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Contact)->create(['name' => 'Driver', 'inverse_name' => 'Companies driven for']);
    $company = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Customer)->create(['name' => 'Company', 'inverse_name' => 'Drivers', 'junction_field_id' => $driver->id]);
    RecordEloquentModel::factory()->of($assignments)->create(['custom_fields' => [$company->id => $acme->id, $driver->id => $sam->id]]);
    RecordEloquentModel::factory()->of($assignments)->create(['custom_fields' => [$company->id => $acme->id, $driver->id => $sam->id]]);
    RecordEloquentModel::factory()->of($assignments)->create(['custom_fields' => [$company->id => $other->id, $driver->id => $kim->id]]);
    RecordEloquentModel::factory()->of($assignments)->create(['custom_fields' => [$company->id => $acme->id]]);

    expect(FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Customer, $acme->id))->toBe([[
        'key' => $company->id,
        'record_id' => $acme->id,
        'name' => 'Drivers',
        'icon' => null,
        'source' => 'Contacts',
        'field' => 'via Assignments',
        'count' => 1,
        'records' => [['id' => $sam->id, 'title' => 'Sam Lee', 'url' => route('contacts.edit', $sam->id)]],
    ]]);

    $fromTheContact = FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Contact, $sam->id);

    expect($fromTheContact)->toHaveCount(1)
        ->and($fromTheContact[0])->toMatchArray(['key' => $driver->id, 'name' => 'Companies driven for', 'source' => 'Assignments', 'field' => 'Driver', 'count' => 2]);
});

it('lists a link to several kinds of record on each kind it points at, under what its end there is called', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $team = ['team_id' => $teamId];
    $acme = CustomerEloquentModel::factory()->create($team);
    $sam = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $acme->id]);
    $vehicles = CustomObjectEloquentModel::factory()->create($team);
    $van = RecordEloquentModel::factory()->of($vehicles)->create();
    $about = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)
        ->alsoLinkingTo(CustomFieldRelationEnum::Contact, 'Raised about')
        ->alsoLinkingTo(CustomFieldRelationEnum::Record, object: $vehicles)
        ->create([...$team, 'name' => 'About', 'inverse_name' => 'Tickets about it']);
    TicketEloquentModel::factory()->create([...$team, 'custom_fields' => [$about->id => $acme->id]]);
    $forSam = TicketEloquentModel::factory()->create([...$team, 'custom_fields' => [$about->id => $sam->id]]);
    $group = fn (CustomFieldRelationEnum $kind, string $id, ?string $objectId = null): array => collect(FindLinkedRecords::to($teamId, $owner->id, $kind, $id, $objectId)[0] ?? [])
        ->only('key', 'name', 'count')->all();

    expect($group(CustomFieldRelationEnum::Customer, $acme->id))->toBe(['key' => $about->id, 'name' => 'Tickets about it', 'count' => 1])
        ->and($group(CustomFieldRelationEnum::Contact, $sam->id))->toBe(['key' => $about->id, 'name' => 'Raised about', 'count' => 1])
        ->and($group(CustomFieldRelationEnum::Record, $van->id, $vehicles->id))->toBe(['key' => $about->id, 'name' => 'Tickets', 'count' => 0])
        ->and(FindLinkedRecords::to($teamId, $owner->id, CustomFieldRelationEnum::Asset, $acme->id))->toBe([])
        ->and(FindLinkedRecords::throughField(CustomField::fromEloquentModel($about), $teamId, $owner->id, $sam->id))
        ->toMatchArray(['name' => 'Raised about', 'count' => 1])
        ->records->toHaveCount(1)
        ->records->{0}->id->toBe($forSam->id);
});
