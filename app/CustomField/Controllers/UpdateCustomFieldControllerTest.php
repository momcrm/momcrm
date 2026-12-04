<?php

declare(strict_types=1);

use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('renames a field and changes its hint, leaving the rest alone', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $field = CustomFieldEloquentModel::factory()->select(['Low', 'High'])->create(['team_id' => $owner->current_team_id]);
    $options = $field->options;

    actingAs($owner)
        ->patch(route('custom-fields.update', $field), ['name' => 'Impact', 'description' => 'How bad it is'])
        ->assertSessionHasNoErrors();

    expect($field->fresh())
        ->name->toBe('Impact')
        ->description->toBe('How bad it is')
        ->options->toEqual($options);
});

it("keeps the ids of a select's existing options when they are renamed, reordered or joined by new ones", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $field = CustomFieldEloquentModel::factory()->select(['Low', 'High'])->create(['team_id' => $owner->current_team_id]);
    [$low, $high] = $field->options;

    actingAs($owner)
        ->patch(route('custom-fields.update', $field), ['options' => [
            ['id' => $high['id'], 'name' => 'Severe', 'hue' => 0],
            ['id' => '019a0000-0000-7000-8000-000000000000', 'name' => 'Medium', 'hue' => null],
            ['id' => $low['id'], 'name' => 'Low', 'hue' => null],
        ]])
        ->assertSessionHasNoErrors();

    $saved = $field->fresh()->options;

    expect($saved)->toHaveCount(3)
        ->and($saved[0])->toEqual(['id' => $high['id'], 'name' => 'Severe', 'hue' => 0])
        ->and($saved[1]['name'])->toBe('Medium')
        ->and($saved[1]['id'])->toBeUuid()->not->toBe('019a0000-0000-7000-8000-000000000000')
        ->and($saved[2])->toEqual(['id' => $low['id'], 'name' => 'Low', 'hue' => null]);
});

it('rejects invalid changes', function (array $input, string $field, string $message): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomFieldEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Region']);
    $text = CustomFieldEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->patch(route('custom-fields.update', $text), $input)
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'taken name' => [['name' => 'Region'], 'name', 'A field with that name already exists here, or in the archive.'],
    'options on a text field' => [['options' => [['name' => 'Gold']]], 'options', 'Only select fields have options.'],
]);

it('refuses to empty a select of its options', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $field = CustomFieldEloquentModel::factory()->select()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->patch(route('custom-fields.update', $field), ['options' => []])
        ->assertSessionHasErrors(['options' => 'Add at least one option.']);
});

it('ignores a new record type or type', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $field = CustomFieldEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->patch(route('custom-fields.update', $field), ['name' => 'Region', 'target' => 'customer', 'type' => 'number'])
        ->assertSessionHasNoErrors();

    expect($field->fresh())->target->toBe(CustomFieldTargetEnum::Ticket->value)->type->toBe('text');
});

it("hides another team's field", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $field = CustomFieldEloquentModel::factory()->create();

    actingAs($owner)->patch(route('custom-fields.update', $field), ['name' => 'Region'])->assertNotFound();
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $field = CustomFieldEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->patch(route('custom-fields.update', $field), ['name' => 'Region'])->assertForbidden();
});

it('renames either end of a link and gives each an icon', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $link = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create(['team_id' => $owner->current_team_id, 'name' => 'Reseller', 'inverse_name' => 'Resold tickets']);

    actingAs($owner)
        ->patch(route('custom-fields.update', $link), ['name' => 'Reseller', 'icon' => 'building', 'inverse_name' => 'Resold tickets', 'inverse_icon' => 'ticket'])
        ->assertSessionHasNoErrors();
    actingAs($owner)
        ->patch(route('custom-fields.update', $link), ['inverse_name' => ' Tickets resold '])
        ->assertSessionHasNoErrors();

    expect($link->fresh())->name->toBe('Reseller')->icon->toBe('building')->inverse_name->toBe('Tickets resold')->inverse_icon->toBe('ticket');

    actingAs($owner)->patch(route('custom-fields.update', $link), ['inverse_name' => ''])->assertSessionHasNoErrors();

    expect($link->fresh()?->inverse_name)->toBeNull();
});

it("rejects a name for a link's other end that is taken there, or is the link's own on the same object", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->create([...$team, 'name' => 'Tier']);
    $link = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create([...$team, 'name' => 'Reseller']);
    $parent = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->linkingTo(CustomFieldRelationEnum::Customer)->create([...$team, 'name' => 'Parent', 'inverse_name' => 'Branches']);
    $text = CustomFieldEloquentModel::factory()->create($team);

    actingAs($owner)->patch(route('custom-fields.update', $link), ['inverse_name' => 'Tier'])
        ->assertSessionHasErrors(['inverse_name' => 'A field with that name already exists there, or in the archive.']);
    actingAs($owner)->patch(route('custom-fields.update', $link), ['inverse_name' => 'Branches'])
        ->assertSessionHasErrors(['inverse_name' => 'A field with that name already exists there, or in the archive.']);
    actingAs($owner)->patch(route('custom-fields.update', $parent), ['inverse_name' => 'parent'])
        ->assertSessionHasErrors(['inverse_name' => 'Give the two ends of the link different names.']);
    actingAs($owner)->patch(route('custom-fields.update', $parent), ['name' => 'Branches'])
        ->assertSessionHasErrors(['name' => 'A field with that name already exists here, or in the archive.']);
    actingAs($owner)->patch(route('custom-fields.update', $text), ['inverse_name' => 'Tickets'])
        ->assertSessionHasErrors(['inverse_name' => 'Only links between objects have a field at the other end.']);

    actingAs($owner)->patch(route('custom-fields.update', $parent), ['name' => 'Branches', 'inverse_name' => 'Parent'])->assertSessionHasNoErrors();
});

it("makes a link's other end skip its junction object through another of the object's links, or stop", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $assignments = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $company = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Customer)->create();
    $driver = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Contact)->create();

    actingAs($owner)->patch(route('custom-fields.update', $company), ['junction_field_id' => $driver->id])->assertSessionHasNoErrors();

    expect($company->fresh()?->junction_field_id)->toBe($driver->id);

    actingAs($owner)->patch(route('custom-fields.update', $company), ['junction_field_id' => null])->assertSessionHasNoErrors();

    expect($company->fresh()?->junction_field_id)->toBeNull();
});

it('rejects a link to skip through that is not another live link to a kind of record on the same custom object', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $assignments = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    $other = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'position' => 1]);
    $company = CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Customer)->create();
    $onTickets = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->create(['team_id' => $teamId]);
    $candidates = [
        'itself' => $company,
        'a link on another object' => CustomFieldEloquentModel::factory()->forObject($other)->linkingTo(CustomFieldRelationEnum::Contact)->create(),
        'a link to a team member' => CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Member)->create(),
        'an archived link' => CustomFieldEloquentModel::factory()->forObject($assignments)->linkingTo(CustomFieldRelationEnum::Contact)->archived()->create(),
        'a text field' => CustomFieldEloquentModel::factory()->forObject($assignments)->create(),
    ];

    foreach ($candidates as $candidate) {
        actingAs($owner)->patch(route('custom-fields.update', $company), ['junction_field_id' => $candidate->id])
            ->assertSessionHasErrors(['junction_field_id' => 'Choose another link on the same object that points at a kind of record.']);
    }

    actingAs($owner)->patch(route('custom-fields.update', $onTickets), ['junction_field_id' => $company->id])
        ->assertSessionHasErrors('junction_field_id');
});

it('renames the end of a link on one of its further kinds of record, leaving the others as they are', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $owner->current_team_id];
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->create([...$team, 'name' => 'Tier']);
    $about = CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)
        ->alsoLinkingTo(CustomFieldRelationEnum::Contact, 'Raised about')
        ->alsoLinkingTo(CustomFieldRelationEnum::Asset, 'Faults')
        ->create([...$team, 'name' => 'About', 'inverse_name' => 'Tickets about it']);

    actingAs($owner)->patch(route('custom-fields.update', $about), ['more_destinations' => [['key' => 'contact', 'inverse_name' => ' Their tickets ', 'inverse_icon' => 'ticket']]])
        ->assertSessionHasNoErrors();

    expect(array_column($about->fresh()?->more_destinations ?? [], null, 'relation'))->toEqual([
        'contact' => ['relation' => 'contact', 'relation_object_id' => null, 'inverse_name' => 'Their tickets', 'inverse_icon' => 'ticket'],
        'asset' => ['relation' => 'asset', 'relation_object_id' => null, 'inverse_name' => 'Faults', 'inverse_icon' => null],
    ])->and($about->fresh()?->inverse_name)->toBe('Tickets about it');

    actingAs($owner)->patch(route('custom-fields.update', $about), ['more_destinations' => [['key' => 'contact', 'inverse_name' => 'tier']]])
        ->assertSessionHasErrors(['more_destinations.0.inverse_name' => 'A field with that name already exists there, or in the archive.']);
    actingAs($owner)->patch(route('custom-fields.update', $about), ['more_destinations' => [['key' => 'customer', 'inverse_name' => 'Subject of']]])
        ->assertSessionHasErrors(['more_destinations.0.key' => 'The link does not point at that kind of record.']);
});
