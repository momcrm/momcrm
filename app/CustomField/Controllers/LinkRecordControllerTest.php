<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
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

it('links a ticket to a customer from the customer, moving it from the customer it was linked to, and answers with the group', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $acme = CustomerEloquentModel::factory()->create($team);
    $other = CustomerEloquentModel::factory()->create($team);
    $serial = CustomFieldEloquentModel::factory()->create($team);
    $reseller = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create([...$team, 'name' => 'Reseller', 'inverse_name' => 'Resold tickets']);
    $ticket = TicketEloquentModel::factory()->create([...$team, 'number' => 7, 'title' => 'Laptop', 'custom_fields' => [$serial->id => 'SN-1', $reseller->id => $other->id]]);

    actingAs($owner)
        ->putJson(route('custom-fields.link', $reseller->id), ['record' => $ticket->id, 'linked' => $acme->id, 'attach' => true])
        ->assertOk()
        ->assertExactJson(['group' => [
            'key' => $reseller->id,
            'record_id' => $acme->id,
            'name' => 'Resold tickets',
            'icon' => null,
            'source' => 'Tickets',
            'field' => 'Reseller',
            'count' => 1,
            'records' => [['id' => $ticket->id, 'title' => '#7 Laptop', 'url' => route('tickets.show', $ticket->id)]],
        ]]);

    expect($ticket->fresh()?->custom_fields)->toEqual([$serial->id => 'SN-1', $reseller->id => $acme->id]);
});

it('takes a link away, leaving a record that has since been linked elsewhere alone', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $acme = CustomerEloquentModel::factory()->create($team);
    $other = CustomerEloquentModel::factory()->create($team);
    $reseller = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $ticket = TicketEloquentModel::factory()->create([...$team, 'custom_fields' => [$reseller->id => $acme->id]]);
    $moved = TicketEloquentModel::factory()->create([...$team, 'custom_fields' => [$reseller->id => $other->id]]);

    actingAs($owner)
        ->putJson(route('custom-fields.link', $reseller->id), ['record' => $ticket->id, 'linked' => $acme->id, 'attach' => false])
        ->assertOk()
        ->assertJsonPath('group.count', 0)
        ->assertJsonPath('group.records', []);
    actingAs($owner)
        ->putJson(route('custom-fields.link', $reseller->id), ['record' => $moved->id, 'linked' => $acme->id, 'attach' => false])
        ->assertOk();

    expect($ticket->fresh()?->custom_fields)->toEqual([])
        ->and($moved->fresh()?->custom_fields)->toEqual([$reseller->id => $other->id]);
});

it("links a custom object's record and notes the change in its activity", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Vehicle']);
    $lessor = CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Customer)->create(['name' => 'Lessor']);
    $van = RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Van']);

    actingAs($owner)
        ->putJson(route('custom-fields.link', $lessor->id), ['record' => $van->id, 'linked' => $acme->id, 'attach' => true])
        ->assertOk()
        ->assertJsonPath('group.records.0.title', 'Van');

    expect($van->fresh()?->custom_fields)->toEqual([$lessor->id => $acme->id])
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::RecordUpdated->value)->where('subject_id', $van->id)->sole()->details)
        ->toEqual(['name' => 'Van', 'object' => 'Vehicle', 'fields' => ['Lessor']]);
});

it('forbids linking a record someone may not change', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create([...$team, 'resources' => ['ticket'], 'actions' => ['update']]);
    $acme = CustomerEloquentModel::factory()->create($team);
    $reseller = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $ticket = TicketEloquentModel::factory()->create($team);

    actingAs($member)
        ->putJson(route('custom-fields.link', $reseller->id), ['record' => $ticket->id, 'linked' => $acme->id, 'attach' => true])
        ->assertForbidden();

    expect($ticket->fresh()?->custom_fields)->toBeEmpty();
});

it('finds nothing to link for a record out of sight, of another kind or another team, or through an archived field', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $acme = CustomerEloquentModel::factory()->create($team);
    $reseller = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $archived = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->archived()->create($team);
    $secret = ProjectEloquentModel::factory()->create([...$team, 'visibility' => 'restricted']);
    $hidden = TicketEloquentModel::factory()->create([...$team, 'project_id' => $secret->id]);
    $ticket = TicketEloquentModel::factory()->create($team);
    $foreign = TicketEloquentModel::factory()->create();
    $link = fn (string $field, string $record): array => [route('custom-fields.link', $field), ['record' => $record, 'linked' => $acme->id, 'attach' => true]];

    actingAs($member)->putJson(...$link($reseller->id, $hidden->id))->assertNotFound();
    actingAs($owner)->putJson(...$link($reseller->id, $acme->id))->assertNotFound();
    actingAs($owner)->putJson(...$link($reseller->id, $foreign->id))->assertNotFound();
    actingAs($owner)->putJson(...$link($archived->id, $ticket->id))->assertNotFound();
});

it("rejects a record to link to that is not one of the team's of the linked kind", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $reseller = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create($team);
    $ticket = TicketEloquentModel::factory()->create($team);
    $foreign = CustomerEloquentModel::factory()->create();

    actingAs($owner)
        ->putJson(route('custom-fields.link', $reseller->id), ['record' => $ticket->id, 'linked' => $foreign->id, 'attach' => true])
        ->assertJsonValidationErrors('linked');
    actingAs($owner)
        ->putJson(route('custom-fields.link', $reseller->id), ['record' => $ticket->id, 'linked' => $ticket->id])
        ->assertJsonValidationErrors(['linked', 'attach']);
});

it('links two records through a junction object by adding the record in between, once, and unlinks them by deleting it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $team = ['team_id' => $teamId];
    $acme = CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);
    $sam = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $acme->id, 'first_name' => 'Sam', 'last_name' => 'Lee']);
    $assignments = CustomObjectEloquentModel::factory()->create([...$team, 'name' => 'Assignment']);
    $driver = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Contact)->create();
    $company = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Customer)->create(['junction_field_id' => $driver->id]);
    $link = ['record' => $sam->id, 'linked' => $acme->id, 'attach' => true];

    actingAs($owner)->putJson(route('custom-fields.link', $company->id), $link)
        ->assertOk()
        ->assertJsonPath('group.count', 1)
        ->assertJsonPath('group.records.0', ['id' => $sam->id, 'title' => 'Sam Lee', 'url' => route('contacts.edit', $sam->id)]);
    actingAs($owner)->putJson(route('custom-fields.link', $company->id), $link)->assertOk();

    $junction = RecordEloquentModel::query()->withoutGlobalScopes()->where('object_id', $assignments->id)->sole();

    expect($junction)->name->toBe('Acme – Sam Lee')
        ->custom_fields->toEqual([$company->id => $acme->id, $driver->id => $sam->id])
        ->created_by_id->toBe($owner->id)
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::RecordCreated->value)->where('subject_id', $junction->id)->exists())->toBeTrue();

    actingAs($owner)->putJson(route('custom-fields.link', $company->id), [...$link, 'attach' => false])
        ->assertOk()
        ->assertJsonPath('group.count', 0);

    expect(RecordEloquentModel::query()->withoutGlobalScopes()->where('object_id', $assignments->id)->exists())->toBeFalse();
});

it('needs leave to add and to delete records of the junction object, and a far record of the right kind', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $team = ['team_id' => $teamId];
    $member = UserEloquentModel::factory()->inTeam($teamId)->create();
    AccessRuleEloquentModel::factory()->deny()->create([...$team, 'resources' => ['record'], 'actions' => ['create', 'delete']]);
    $acme = CustomerEloquentModel::factory()->create($team);
    $sam = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $acme->id]);
    $assignments = CustomObjectEloquentModel::factory()->create($team);
    $driver = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Contact)->create();
    $company = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Customer)->create(['junction_field_id' => $driver->id]);

    actingAs($member)->putJson(route('custom-fields.link', $company->id), ['record' => $sam->id, 'linked' => $acme->id, 'attach' => true])->assertForbidden();
    actingAs($member)->putJson(route('custom-fields.link', $company->id), ['record' => $sam->id, 'linked' => $acme->id, 'attach' => false])->assertForbidden();
    actingAs($owner)->putJson(route('custom-fields.link', $company->id), ['record' => $acme->id, 'linked' => $acme->id, 'attach' => true])->assertJsonValidationErrors('record');

    expect(RecordEloquentModel::query()->withoutGlobalScopes()->where('object_id', $assignments->id)->exists())->toBeFalse();
});

it('links a ticket to a record of any kind its link can point at, and to no other kind', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    $acme = CustomerEloquentModel::factory()->create($team);
    $sam = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $acme->id]);
    $about = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)
        ->alsoLinkingTo(CustomFieldRelationEnum::Contact, 'Raised about')
        ->create($team);
    $ticket = TicketEloquentModel::factory()->create([...$team, 'custom_fields' => [$about->id => $acme->id]]);
    $project = ProjectEloquentModel::factory()->create($team);

    actingAs($owner)->putJson(route('custom-fields.link', $about->id), ['record' => $ticket->id, 'linked' => $sam->id, 'attach' => true])
        ->assertOk()
        ->assertJsonPath('group.name', 'Raised about')
        ->assertJsonPath('group.count', 1);

    expect($ticket->fresh()?->custom_fields)->toBe([$about->id => $sam->id]);

    actingAs($owner)->putJson(route('custom-fields.link', $about->id), ['record' => $ticket->id, 'linked' => $project->id, 'attach' => true])
        ->assertJsonValidationErrors('linked');
});
