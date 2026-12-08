<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

function boardStatusId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, $name)->getId()->toString();
}

/**
 * The first names in a status's column, in board order.
 *
 * @return list<string>
 */
function boardColumn(string $teamId, string $status): array
{
    return LeadEloquentModel::query()
        ->withoutGlobalScopes()
        ->where('team_id', $teamId)
        ->where('status_id', boardStatusId($teamId, $status))
        ->orderBy('position')
        ->pluck('first_name')
        ->all();
}

it('moves a lead to a place in another status, records the change and closes up both columns', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $moved = LeadEloquentModel::factory()->inStatus('New')->create(['team_id' => $teamId, 'first_name' => 'Moved', 'last_name' => 'Lead', 'position' => 0]);
    LeadEloquentModel::factory()->inStatus('New')->create(['team_id' => $teamId, 'first_name' => 'Stays', 'position' => 1]);
    LeadEloquentModel::factory()->inStatus('Contacted')->create(['team_id' => $teamId, 'first_name' => 'First', 'position' => 0]);
    LeadEloquentModel::factory()->inStatus('Contacted')->create(['team_id' => $teamId, 'first_name' => 'Second', 'position' => 1]);

    actingAs($user)
        ->from(route('leads.index', ['view' => 'board']))
        ->put(route('leads.move', $moved->id), ['status_id' => boardStatusId($teamId, 'Contacted'), 'position' => 1])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('leads.index', ['view' => 'board']));

    expect(boardColumn($teamId, 'Contacted'))->toBe(['First', 'Moved', 'Second'])
        ->and(boardColumn($teamId, 'New'))->toBe(['Stays'])
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadStatusChanged->value)->sole()->details)
        ->toEqual(['name' => 'Moved Lead', 'from' => 'New', 'to' => 'Contacted', 'reason' => null]);
});

it('reorders a lead in its own column without recording anything', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'A', 'position' => 0]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'B', 'position' => 1]);
    $last = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'C', 'position' => 2]);

    actingAs($user)
        ->put(route('leads.move', $last->id), ['status_id' => boardStatusId($teamId, 'New'), 'position' => 0])
        ->assertSessionHasNoErrors();

    expect(boardColumn($teamId, 'New'))->toBe(['C', 'A', 'B'])
        ->and(ActivityEloquentModel::query()->count())->toBe(0);
});

it('puts a lead at the end of a column when asked for a place past it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $moved = LeadEloquentModel::factory()->inStatus('New')->create(['team_id' => $teamId, 'first_name' => 'Moved']);
    LeadEloquentModel::factory()->inStatus('Nurture')->create(['team_id' => $teamId, 'first_name' => 'Only', 'position' => 4]);

    actingAs($user)
        ->put(route('leads.move', $moved->id), ['status_id' => boardStatusId($teamId, 'Nurture'), 'position' => 99])
        ->assertSessionHasNoErrors();

    expect(boardColumn($teamId, 'Nurture'))->toBe(['Only', 'Moved'])
        ->and(LeadEloquentModel::query()->pluck('position', 'first_name')->all())->toEqual(['Moved' => 1, 'Only' => 0]);
});

it('moves a lead to a lost status only with a reason, and records the reason with the change', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Ada', 'last_name' => 'Byrne']);
    $budget = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Budget')->getId()->toString();

    actingAs($user)
        ->put(route('leads.move', $lead->id), ['status_id' => boardStatusId($teamId, 'Junk'), 'position' => 0])
        ->assertSessionHasErrors(['lost_reason_id' => 'Choose why the lead was lost.']);

    expect($lead->fresh()->status_id)->toBe(boardStatusId($teamId, 'New'));

    actingAs($user)
        ->put(route('leads.move', $lead->id), ['status_id' => boardStatusId($teamId, 'Junk'), 'position' => 0, 'lost_reason_id' => $budget])
        ->assertSessionHasNoErrors();

    expect($lead->fresh())
        ->status_id->toBe(boardStatusId($teamId, 'Junk'))
        ->lost_reason_id->toBe($budget)
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadStatusChanged->value)->sole()->details)
        ->toEqual(['name' => 'Ada Byrne', 'from' => 'New', 'to' => 'Junk', 'reason' => 'Budget'])
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadUpdated->value)->count())->toBe(0);
});

it("keeps a lost lead's reason when it moves within the lost statuses, and clears it when it leaves them", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $budget = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Budget')->getId()->toString();
    $lead = LeadEloquentModel::factory()->inStatus('Junk')->create(['team_id' => $teamId, 'lost_reason_id' => $budget]);

    actingAs($user)
        ->put(route('leads.move', $lead->id), ['status_id' => boardStatusId($teamId, 'Unqualified'), 'position' => 0])
        ->assertSessionHasNoErrors();

    expect($lead->fresh()->lost_reason_id)->toBe($budget);

    actingAs($user)
        ->put(route('leads.move', $lead->id), ['status_id' => boardStatusId($teamId, 'Contacted'), 'position' => 0])
        ->assertSessionHasNoErrors();

    expect($lead->fresh())
        ->status_id->toBe(boardStatusId($teamId, 'Contacted'))
        ->lost_reason_id->toBeNull();
});

it('checks the move', function (Closure $move, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($user)
        ->put(route('leads.move', $lead->id), $move($teamId))
        ->assertSessionHasErrors($field);

    expect($lead->fresh()->status_id)->toBe(boardStatusId($teamId, 'New'));
})->with([
    'no status' => [fn (): array => ['position' => 0], 'status_id'],
    "another list's choice" => [fn (string $teamId): array => ['status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadSource, 'Referral')->getId()->toString(), 'position' => 0], 'status_id'],
    'no place' => [fn (string $teamId): array => ['status_id' => boardStatusId($teamId, 'Contacted')], 'position'],
    'a place before the first' => [fn (string $teamId): array => ['status_id' => boardStatusId($teamId, 'Contacted'), 'position' => -1], 'position'],
]);

it("returns not found for another team's lead", function (): void {
    $other = LeadEloquentModel::factory()->create();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->put(route('leads.move', $other->id), ['status_id' => boardStatusId((string) $other->team_id, 'Contacted'), 'position' => 0])
        ->assertNotFound();
});

it('forbids someone an access rule stops from updating leads', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->inTeam($teamId)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['lead'], 'actions' => ['update']]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($member)
        ->put(route('leads.move', $lead->id), ['status_id' => boardStatusId($teamId, 'Contacted'), 'position' => 0])
        ->assertForbidden();

    expect($lead->fresh()->status_id)->toBe(boardStatusId($teamId, 'New'));
});

it('requires authentication', function (): void {
    $lead = LeadEloquentModel::factory()->create();

    put(route('leads.move', $lead->id), ['status_id' => boardStatusId((string) $lead->team_id, 'Contacted'), 'position' => 0])
        ->assertRedirect(route('login'));
});
