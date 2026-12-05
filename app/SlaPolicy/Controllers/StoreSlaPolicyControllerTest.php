<?php

declare(strict_types=1);

use App\Choice\ChoiceEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\SlaPolicy\Actions\FindSlaPolicy;
use App\SlaPolicy\SlaPolicyEloquentModel;
use App\User\UserEloquentModel;
use App\WorkSchedule\WorkScheduleEloquentModel;

use function Pest\Laravel\actingAs;

it('adds a default policy in business hours, for chosen companies', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $urgent = ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $teamId]);
    $low = ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $teamId]);
    $schedule = WorkScheduleEloquentModel::factory()->forTeam($teamId)->weekdays('09:00', '17:00')->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $old = SlaPolicyEloquentModel::factory()->default()->create(['team_id' => $teamId, 'name' => 'Old']);

    actingAs($owner)
        ->post(route('sla-policies.store'), [
            'name' => 'Standard',
            'is_default' => true,
            'work_schedule_id' => $schedule->id,
            'timezone' => 'Australia/Perth',
            'targets' => [
                $urgent->id => ['response' => 30, 'resolution' => 240],
                $low->id => ['response' => null, 'resolution' => null],
            ],
            'customer_ids' => [$customer->id],
        ])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Standard added.']);

    $policy = FindSlaPolicy::forCustomer($teamId, null);

    expect($policy->toSummary())->toMatchArray([
        'name' => 'Standard',
        'is_default' => true,
        'work_schedule_id' => $schedule->id,
        'timezone' => 'Australia/Perth',
        'targets' => [$urgent->id => ['response' => 30, 'resolution' => 240]],
    ])
        ->and($old->refresh()->is_default)->toBeFalse()
        ->and(FindSlaPolicy::customerIdsByPolicy($teamId))->toBe([$policy->getId()->toString() => [$customer->id]]);
});

it('checks the fields', function (Closure $input, string $field): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $priority = ChoiceEloquentModel::factory()->ticketPriority()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->post(route('sla-policies.store'), [
            'name' => 'Standard',
            'timezone' => 'UTC',
            'targets' => [],
            ...$input($priority->id),
        ])
        ->assertSessionHasErrors($field);
})->with([
    'no name' => [fn (string $priority): array => ['name' => ''], 'name'],
    'an unknown time zone' => [fn (string $priority): array => ['timezone' => 'Mars/Base'], 'timezone'],
    'another team\'s schedule' => [fn (string $priority): array => ['work_schedule_id' => WorkScheduleEloquentModel::factory()->create()->id], 'work_schedule_id'],
    'another team\'s company' => [fn (string $priority): array => ['customer_ids' => [CustomerEloquentModel::factory()->create()->id]], 'customer_ids.0'],
    'a priority not the team\'s' => [fn (string $priority): array => ['targets' => [ChoiceEloquentModel::factory()->ticketPriority()->create()->id => ['response' => 30]]], 'targets'],
    'a target under a minute' => [fn (string $priority): array => ['targets' => [$priority => ['response' => 0]]], 'targets.*.response'],
    'resolution before response' => [fn (string $priority): array => ['targets' => [$priority => ['response' => 120, 'resolution' => 60]]], 'targets.*.resolution'],
]);

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)
        ->post(route('sla-policies.store'), ['name' => 'Standard', 'timezone' => 'UTC', 'targets' => []])
        ->assertForbidden();
});
