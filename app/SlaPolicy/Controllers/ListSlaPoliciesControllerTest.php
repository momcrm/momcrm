<?php

declare(strict_types=1);

use App\Choice\ChoiceEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\SlaPolicy\SlaPolicyEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it('shows an owner the policies, the default first, with their companies', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $priority = ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $teamId]);
    $premium = SlaPolicyEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Premium']);
    SlaPolicyEloquentModel::factory()->default()->targets([$priority->id => ['response' => 60, 'resolution' => 480]])
        ->create(['team_id' => $teamId, 'name' => 'Standard']);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'sla_policy_id' => $premium->id]);
    SlaPolicyEloquentModel::factory()->create(['name' => 'Elsewhere']);

    actingAs($owner)
        ->get(route('sla-policies.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/slas')
            ->has('policies', 2)
            ->where('policies.0.name', 'Standard')
            ->where('policies.0.is_default', true)
            ->where("policies.0.targets.{$priority->id}", ['response' => 60, 'resolution' => 480])
            ->where('policies.1.name', 'Premium')
            ->where('policies.1.customer_ids', [$customer->id])
            ->has('priorities')
            ->has('workSchedules')
            ->has('customers')
            ->has('timezone'));
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)->get(route('sla-policies.index'))->assertForbidden();
});
