<?php

declare(strict_types=1);

use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomObject\CustomObjectEloquentModel;
use App\CustomObject\StandardObjectEnum;
use App\Record\RecordEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('shows the owner every live object, built-in ones first, with its records counted', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId, 'name_plural' => 'Vehicles']);
    CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $teamId]);
    CustomObjectEloquentModel::factory()->create();
    RecordEloquentModel::factory()->of($vehicles)->count(2)->create();

    $builtIn = count(StandardObjectEnum::cases());

    actingAs($owner)
        ->get(route('custom-objects.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/objects-overview')
            ->has('objects', $builtIn + 1)
            ->where('objects.0.key', 'ticket')
            ->where('objects.0.is_standard', true)
            ->where("objects.{$builtIn}.key", $vehicles->id)
            ->where("objects.{$builtIn}.label", 'Vehicles')
            ->where("objects.{$builtIn}.is_standard", false)
            ->where("objects.{$builtIn}.records_count", 2),
        );
});

it('says which fields link to another object, built-in and custom', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $teamId]);
    CustomFieldEloquentModel::factory()->forObject($vehicles)->linkingTo(CustomFieldRelationEnum::Customer)->create(['name' => 'Owner']);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Ticket)->linkingToObject($vehicles)->create(['team_id' => $teamId, 'name' => 'Vehicle']);

    $builtIn = count(StandardObjectEnum::cases());

    actingAs($owner)
        ->get(route('custom-objects.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('objects.0.fields.0', ['name' => 'Title', 'links_to' => null])
            ->where('objects.0.fields.6', ['name' => 'Company', 'links_to' => 'customer'])
            ->where('objects.0.fields.15', ['name' => 'Vehicle', 'links_to' => $vehicles->id])
            ->where("objects.{$builtIn}.fields", [
                ['name' => 'Name', 'links_to' => null],
                ['name' => 'Owner', 'links_to' => 'customer'],
            ]),
        );
});

it('drops archived fields, and does not draw a link to a team member or an archived object', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $archived = CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $teamId]);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Milestone)->linkingTo(CustomFieldRelationEnum::Member)->create(['team_id' => $teamId, 'name' => 'Approver']);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Milestone)->linkingToObject($archived)->create(['team_id' => $teamId, 'name' => 'Old thing']);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Milestone)->archived()->create(['team_id' => $teamId, 'name' => 'Retired']);

    actingAs($owner)
        ->get(route('custom-objects.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('objects.9.key', 'milestone')
            ->where('objects.9.fields', [
                ['name' => 'Name', 'links_to' => null],
                ['name' => 'Project', 'links_to' => 'project'],
                ['name' => 'Due date', 'links_to' => null],
                ['name' => 'Done', 'links_to' => null],
                ['name' => 'Approver', 'links_to' => null],
                ['name' => 'Old thing', 'links_to' => null],
            ]),
        );
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)->get(route('custom-objects.overview'))->assertForbidden();
});

it('lists a link to several kinds of record once for each', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomFieldEloquentModel::factory()->linkingTo(CustomFieldRelationEnum::Customer)->alsoLinkingTo(CustomFieldRelationEnum::Contact)
        ->create(['team_id' => $owner->current_team_id, 'name' => 'About']);

    actingAs($owner)
        ->get(route('custom-objects.overview'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('objects.0.fields.15', ['name' => 'About', 'links_to' => 'customer'])
            ->where('objects.0.fields.16', ['name' => 'About', 'links_to' => 'contact']),
        );
});
