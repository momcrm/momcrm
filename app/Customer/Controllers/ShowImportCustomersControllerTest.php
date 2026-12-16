<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('shows the import page', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('customers.import'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('customers/import')->where('maxRows', 1000));
});

it('needs the right to import companies', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['customer'], 'actions' => ['import']]);

    actingAs($member)->get(route('customers.import'))->assertForbidden();
});
