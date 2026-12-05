<?php

declare(strict_types=1);

use App\Choice\ChoiceEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\SlaPolicy\Actions\FindSlaPolicy;
use App\SlaPolicy\SlaPolicyEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('changes a policy and moves companies on and off it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $priority = ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $teamId]);
    $policy = SlaPolicyEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Premium']);
    $leaving = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'sla_policy_id' => $policy->id]);
    $joining = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($owner)
        ->put(route('sla-policies.update', $policy->id), [
            'name' => 'Premium plus',
            'is_default' => false,
            'work_schedule_id' => null,
            'timezone' => 'Europe/London',
            'targets' => [$priority->id => ['response' => 15, 'resolution' => null]],
            'customer_ids' => [$joining->id],
        ])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Premium plus saved.']);

    expect(FindSlaPolicy::byIdForTeam($policy->id, $teamId)->toSummary())->toMatchArray([
        'name' => 'Premium plus',
        'timezone' => 'Europe/London',
        'targets' => [$priority->id => ['response' => 15, 'resolution' => null]],
    ])
        ->and($leaving->refresh()->getAttribute('sla_policy_id'))->toBeNull()
        ->and($joining->refresh()->getAttribute('sla_policy_id'))->toBe($policy->id);
});

it('hides another team\'s policy', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $policy = SlaPolicyEloquentModel::factory()->create();

    actingAs($owner)
        ->put(route('sla-policies.update', $policy->id), ['name' => 'Mine', 'timezone' => 'UTC', 'targets' => []])
        ->assertNotFound();
});

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $policy = SlaPolicyEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->put(route('sla-policies.update', $policy->id), ['name' => 'Mine', 'timezone' => 'UTC', 'targets' => []])
        ->assertForbidden();
});
