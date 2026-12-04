<?php

declare(strict_types=1);

use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('adds a text field to the bottom of a record type', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomFieldEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'position' => 3]);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'ticket', 'type' => 'text', 'name' => ' Serial number ', 'description' => 'From the sticker'])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('custom-objects.fields', 'ticket')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Serial number added.']);

    expect(FindCustomField::listForTeam($owner->current_team_id, CustomFieldTargetEnum::Ticket)->last()?->toSummary())
        ->toMatchArray([
            'target' => 'ticket',
            'type' => 'text',
            'name' => 'Serial number',
            'description' => 'From the sticker',
            'options' => [],
            'position' => 4,
            'is_archived' => false,
        ]);
});

it('adds a select with its options in order, each with an id', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('custom-fields.store'), [
            'target' => 'customer',
            'type' => 'select',
            'name' => 'Tier',
            'options' => [['name' => 'Gold', 'hue' => 90], ['name' => 'Silver', 'hue' => null]],
        ])
        ->assertSessionHasNoErrors();

    $options = FindCustomField::listForTeam($owner->current_team_id, CustomFieldTargetEnum::Customer)->first()->getOptions()->toOptions();

    expect($options)->toHaveCount(2)
        ->and($options[0])->toMatchArray(['name' => 'Gold', 'hue' => 90])
        ->and($options[1])->toMatchArray(['name' => 'Silver', 'hue' => null])
        ->and($options[0]['id'])->toBeUuid()->not->toBe($options[1]['id']);
});

it('adds a record link that points at customers', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'ticket', 'type' => 'relation', 'name' => 'Reseller', 'relation' => 'customer'])
        ->assertSessionHasNoErrors();

    expect(FindCustomField::listForTeam($owner->current_team_id, CustomFieldTargetEnum::Ticket)->first()?->toSummary())
        ->toMatchArray(['type' => 'relation', 'relation' => 'customer', 'options' => []]);
});

it('allows the same name on another record type', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomFieldEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Region']);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'customer', 'type' => 'text', 'name' => 'Region'])
        ->assertSessionHasNoErrors();
});

it('rejects invalid fields', function (array $input, string $field, string $message): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomFieldEloquentModel::factory()->archived()->create(['team_id' => $owner->current_team_id, 'name' => 'Region']);

    actingAs($owner)
        ->post(route('custom-fields.store'), $input)
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'unknown record type' => [['target' => 'payment', 'type' => 'text', 'name' => 'Region 2'], 'target', 'The selected target is invalid.'],
    'unknown type' => [['target' => 'ticket', 'type' => 'colour', 'name' => 'Region 2'], 'type', 'The selected type is invalid.'],
    'taken name, even archived' => [['target' => 'ticket', 'type' => 'text', 'name' => 'Region'], 'name', 'A field with that name already exists here, or in the archive.'],
    'select without options' => [['target' => 'ticket', 'type' => 'select', 'name' => 'Tier'], 'options', 'Add at least one option.'],
    'options on a text field' => [['target' => 'ticket', 'type' => 'text', 'name' => 'Tier', 'options' => [['name' => 'Gold']]], 'options', 'Only select fields have options.'],
    'two options with one name' => [['target' => 'ticket', 'type' => 'multi_select', 'name' => 'Tier', 'options' => [['name' => 'Gold'], ['name' => 'gold']]], 'options.0.name', 'Two options have the same name.'],
    'record link without a kind' => [['target' => 'ticket', 'type' => 'relation', 'name' => 'Reseller'], 'relation', 'Choose what the field links to.'],
    'unknown kind of record' => [['target' => 'ticket', 'type' => 'relation', 'name' => 'Reseller', 'relation' => 'payment'], 'relation', 'Choose a kind of record the field can link to.'],
    'a kind on a text field' => [['target' => 'ticket', 'type' => 'text', 'name' => 'Reseller', 'relation' => 'customer'], 'relation', 'Only record links say what they link to.'],
    'option without a name' => [['target' => 'ticket', 'type' => 'select', 'name' => 'Tier', 'options' => [['name' => '']]], 'options.0.name', 'Give every option a name.'],
]);

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)
        ->post(route('custom-fields.store'), ['target' => 'ticket', 'type' => 'text', 'name' => 'Region'])
        ->assertForbidden();
});

it('adds a field to a custom object, where another object may have one of the same name', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $licences = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    CustomFieldEloquentModel::factory()->forObject($licences)->create(['name' => 'Expires', 'position' => 4]);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'record', 'object_id' => $vehicles->id, 'type' => 'date', 'name' => 'Expires'])
        ->assertSessionHasNoErrors();

    expect(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Record, objectId: $vehicles->id)->first()?->toSummary())
        ->toMatchArray(['target' => 'record', 'object_id' => $vehicles->id, 'type' => 'date', 'name' => 'Expires', 'position' => 0]);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'record', 'object_id' => $vehicles->id, 'type' => 'text', 'name' => 'Expires'])
        ->assertSessionHasErrors('name');
});

it('needs one of the team\'s objects for a field on a custom object, and none otherwise', function (array $input, string $message): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $foreign = CustomObjectEloquentModel::factory()->create();
    $input = array_map(fn (mixed $value): mixed => $value === '{foreign}' ? $foreign->id : $value, $input);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['type' => 'text', 'name' => 'Plate', ...$input])
        ->assertSessionHasErrors(['object_id' => $message]);
})->with([
    'no object' => [['target' => 'record'], 'Choose the object the field is for.'],
    "another team's object" => [['target' => 'record', 'object_id' => '{foreign}'], 'Choose one of your objects.'],
    'an object on a ticket field' => [['target' => 'ticket', 'object_id' => '{foreign}'], 'Only fields on custom objects name an object.'],
]);

it("adds a link to a custom object's records, which needs one of the team's live objects", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $archived = CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $teamId]);
    $link = ['target' => 'ticket', 'type' => 'relation', 'relation' => 'record', 'name' => 'Vehicle'];

    actingAs($owner)->post(route('custom-fields.store'), $link)
        ->assertSessionHasErrors(['relation_object_id' => 'Choose the object the field links to.']);
    actingAs($owner)->post(route('custom-fields.store'), [...$link, 'relation_object_id' => $archived->id])
        ->assertSessionHasErrors(['relation_object_id' => 'Choose one of your objects to link to.']);
    actingAs($owner)->post(route('custom-fields.store'), ['target' => 'ticket', 'type' => 'relation', 'relation' => 'customer', 'name' => 'Reseller', 'relation_object_id' => $vehicles->id])
        ->assertSessionHasErrors(['relation_object_id' => 'Only links to a custom object name one.']);

    actingAs($owner)->post(route('custom-fields.store'), [...$link, 'relation_object_id' => $vehicles->id])->assertSessionHasNoErrors();

    expect(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Ticket)->first()?->toSummary())
        ->toMatchArray(['type' => 'relation', 'relation' => 'record', 'relation_object_id' => $vehicles->id]);
});

it('adds a link with a name and an icon for each of its ends', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'ticket', 'type' => 'relation', 'relation_type' => 'belongs_to', 'relation' => 'customer', 'name' => 'Reseller', 'icon' => 'building', 'inverse_name' => ' Resold tickets ', 'inverse_icon' => 'ticket'])
        ->assertSessionHasNoErrors();

    expect(FindCustomField::listForTeam($owner->current_team_id, CustomFieldTargetEnum::Ticket)->first()?->toSummary())
        ->toMatchArray(['name' => 'Reseller', 'icon' => 'building', 'relation' => 'customer', 'inverse_name' => 'Resold tickets', 'inverse_icon' => 'ticket']);
});

it('adds a "has many" link as a field on the other kind of record that points back', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    CustomFieldEloquentModel::factory()->forObject($vehicles)->create(['position' => 2]);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'customer', 'type' => 'relation', 'relation_type' => 'has_many', 'relation' => 'record', 'relation_object_id' => $vehicles->id, 'name' => 'Leased vehicles', 'icon' => 'truck', 'inverse_name' => 'Lessor', 'inverse_icon' => 'building', 'description' => 'Who owns it'])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('custom-objects.fields', 'customer')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Leased vehicles added.']);

    expect(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Customer))->toHaveCount(0)
        ->and(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Record, objectId: $vehicles->id)->last()?->toSummary())
        ->toMatchArray(['target' => 'record', 'object_id' => $vehicles->id, 'name' => 'Lessor', 'icon' => 'building', 'relation' => 'customer', 'relation_object_id' => null, 'inverse_name' => 'Leased vehicles', 'inverse_icon' => 'truck', 'description' => 'Who owns it', 'position' => 3]);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['target' => 'record', 'object_id' => $vehicles->id, 'type' => 'relation', 'relation_type' => 'has_many', 'relation' => 'ticket', 'name' => 'Repairs', 'inverse_name' => 'Vehicle'])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('custom-objects.fields', $vehicles->id);

    expect(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Ticket)->first()?->toSummary())
        ->toMatchArray(['target' => 'ticket', 'object_id' => null, 'name' => 'Vehicle', 'relation' => 'record', 'relation_object_id' => $vehicles->id, 'inverse_name' => 'Repairs']);
});

it('rejects a link whose ends are not both named apart from what is already there', function (array $input, string $field, string $message): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->archived()->create([...$team, 'name' => 'Tier']);
    CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create([...$team, 'name' => 'Reseller', 'inverse_name' => 'Resold tickets']);

    actingAs($owner)
        ->post(route('custom-fields.store'), ['type' => 'relation', 'name' => 'Partner', ...$input])
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'the other end named as a field there' => [['target' => 'ticket', 'relation' => 'customer', 'inverse_name' => 'tier'], 'inverse_name', 'A field with that name already exists there, or in the archive.'],
    "the other end named as another link's end there" => [['target' => 'ticket', 'relation' => 'customer', 'inverse_name' => 'Resold tickets'], 'inverse_name', 'A field with that name already exists there, or in the archive.'],
    "a field named as a link's end here" => [['target' => 'customer', 'type' => 'text', 'name' => 'Resold Tickets'], 'name', 'A field with that name already exists here, or in the archive.'],
    'a link from an object to itself with one name' => [['target' => 'customer', 'relation' => 'customer', 'inverse_name' => 'partner'], 'inverse_name', 'Give the two ends of the link different names.'],
    'has many team members' => [['target' => 'ticket', 'relation_type' => 'has_many', 'relation' => 'member', 'inverse_name' => 'Ticket'], 'relation', 'Choose a kind of record the field can link to.'],
    'has many without the field on the other object' => [['target' => 'customer', 'relation_type' => 'has_many', 'relation' => 'ticket'], 'inverse_name', 'Name the field on the other object.'],
    'has many whose field is taken on the other object' => [['target' => 'customer', 'relation_type' => 'has_many', 'relation' => 'ticket', 'inverse_name' => 'Reseller'], 'inverse_name', 'A field with that name already exists there, or in the archive.'],
    'another end on a text field' => [['target' => 'ticket', 'type' => 'text', 'inverse_name' => 'Tickets'], 'inverse_name', 'Only links between objects have a field at the other end.'],
    'another end on a link to a team member' => [['target' => 'ticket', 'relation' => 'member', 'inverse_name' => 'Tickets'], 'inverse_name', 'Only links between objects have a field at the other end.'],
    'an unknown relation type' => [['target' => 'ticket', 'relation' => 'customer', 'relation_type' => 'many_to_many'], 'relation_type', 'The selected relation type is invalid.'],
]);

it('adds a link that can point at several kinds of record, with an end on each', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($owner)
        ->post(route('custom-fields.store'), [
            'target' => 'ticket', 'type' => 'relation', 'relation_type' => 'belongs_to', 'name' => 'About',
            'relation' => 'customer', 'inverse_name' => 'Tickets about it',
            'more_destinations' => [
                ['relation' => 'contact', 'inverse_name' => ' Raised about ', 'inverse_icon' => 'ticket'],
                ['relation' => 'record', 'relation_object_id' => $vehicles->id],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect(FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Ticket)->first()?->toSummary()['destinations'])->toBe([
        ['key' => 'customer', 'relation' => 'customer', 'relation_object_id' => null, 'inverse_name' => 'Tickets about it', 'inverse_icon' => null],
        ['key' => 'contact', 'relation' => 'contact', 'relation_object_id' => null, 'inverse_name' => 'Raised about', 'inverse_icon' => 'ticket'],
        ['key' => $vehicles->id, 'relation' => 'record', 'relation_object_id' => $vehicles->id, 'inverse_name' => null, 'inverse_icon' => null],
    ]);
});

it('rejects further kinds of record a link cannot point at', function (array $input, string $field, string $message): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->create([...$team, 'name' => 'Tier']);
    $foreign = CustomObjectEloquentModel::factory()->create();
    $more = $input['more_destinations'] ?? [];

    actingAs($owner)
        ->post(route('custom-fields.store'), [
            'target' => 'ticket', 'type' => 'relation', 'relation' => 'customer', 'name' => 'About', ...$input,
            'more_destinations' => array_map(fn (array $entry): array => array_key_exists('relation_object_id', $entry) ? [...$entry, 'relation_object_id' => $foreign->id] : $entry, $more),
        ])
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'the first kind again' => [['more_destinations' => [['relation' => 'customer']]], 'more_destinations', 'Choose each kind of record once.'],
    'one kind twice' => [['more_destinations' => [['relation' => 'contact'], ['relation' => 'contact']]], 'more_destinations', 'Choose each kind of record once.'],
    'team members' => [['more_destinations' => [['relation' => 'member']]], 'more_destinations.0.relation', 'Choose a kind of record the field can link to.'],
    "another team's object" => [['more_destinations' => [['relation' => 'record', 'relation_object_id' => true]]], 'more_destinations.0.relation_object_id', 'Choose one of your objects to link to.'],
    'an end named as a field there' => [['more_destinations' => [['relation' => 'contact', 'inverse_name' => 'tier']]], 'more_destinations.0.inverse_name', 'A field with that name already exists there, or in the archive.'],
    'an end on its own object named as the field' => [['more_destinations' => [['relation' => 'ticket', 'inverse_name' => 'about']]], 'more_destinations.0.inverse_name', 'Give the two ends of the link different names.'],
    'a "has many" link' => [['relation_type' => 'has_many', 'inverse_name' => 'Subject', 'more_destinations' => [['relation' => 'contact']]], 'more_destinations', 'Only a "belongs to" link can point at several kinds of record.'],
    'a link to a team member' => [['relation' => 'member', 'more_destinations' => [['relation' => 'contact']]], 'more_destinations', 'Only a "belongs to" link can point at several kinds of record.'],
]);
