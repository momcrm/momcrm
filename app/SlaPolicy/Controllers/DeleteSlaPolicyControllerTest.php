<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\SlaPolicy\SlaPolicyEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('deletes a policy, and its companies go back to the default', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $policy = SlaPolicyEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Premium']);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'sla_policy_id' => $policy->id]);

    actingAs($owner)
        ->delete(route('sla-policies.destroy', $policy->id))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Premium deleted.']);

    expect(SlaPolicyEloquentModel::query()->withoutGlobalScopes()->whereKey($policy->id)->exists())->toBeFalse()
        ->and($customer->refresh()->getAttribute('sla_policy_id'))->toBeNull();
});

it('hides another team\'s policy', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->delete(route('sla-policies.destroy', SlaPolicyEloquentModel::factory()->create()->id))
        ->assertNotFound();
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $policy = SlaPolicyEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->delete(route('sla-policies.destroy', $policy->id))->assertForbidden();
});
