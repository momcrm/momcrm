<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Deal\DealEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

function dealBoardStatusId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::DealStatus, $name)->getId()->toString();
}

/**
 * The names in a status's column, in board order.
 *
 * @return list<string>
 */
function dealBoardColumn(string $teamId, string $status): array
{
    return DealEloquentModel::query()
        ->withoutGlobalScopes()
        ->where('team_id', $teamId)
        ->where('status_id', dealBoardStatusId($teamId, $status))
        ->orderBy('position')
        ->pluck('name')
        ->all();
}

it('moves a deal to a place in another status, records the change and closes up both columns', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $moved = DealEloquentModel::factory()->inStatus('Qualification')->create(['team_id' => $teamId, 'name' => 'Moved', 'position' => 0]);
    DealEloquentModel::factory()->inStatus('Qualification')->create(['team_id' => $teamId, 'name' => 'Stays', 'position' => 1]);
    DealEloquentModel::factory()->inStatus('Demo')->create(['team_id' => $teamId, 'name' => 'First', 'position' => 0]);
    DealEloquentModel::factory()->inStatus('Demo')->create(['team_id' => $teamId, 'name' => 'Second', 'position' => 1]);

    actingAs($user)
        ->from(route('deals.index', ['view' => 'board']))
        ->put(route('deals.move', $moved->id), ['status_id' => dealBoardStatusId($teamId, 'Demo'), 'position' => 1])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('deals.index', ['view' => 'board']));

    expect(dealBoardColumn($teamId, 'Demo'))->toBe(['First', 'Moved', 'Second'])
        ->and(dealBoardColumn($teamId, 'Qualification'))->toBe(['Stays'])
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealStatusChanged->value)->sole()->details)
        ->toEqual(['name' => 'Moved', 'from' => 'Qualification', 'to' => 'Demo', 'reason' => null]);
});

it('reorders a deal in its own column without recording anything', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'A', 'position' => 0]);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'B', 'position' => 1]);
    $last = DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'C', 'position' => 2]);

    actingAs($user)
        ->put(route('deals.move', $last->id), ['status_id' => dealBoardStatusId($teamId, 'Qualification'), 'position' => 0])
        ->assertSessionHasNoErrors();

    expect(dealBoardColumn($teamId, 'Qualification'))->toBe(['C', 'A', 'B'])
        ->and(ActivityEloquentModel::query()->count())->toBe(0);
});

it('puts a deal at the end of a column when asked for a place past it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $moved = DealEloquentModel::factory()->inStatus('Qualification')->create(['team_id' => $teamId, 'name' => 'Moved']);
    DealEloquentModel::factory()->inStatus('Proposal')->create(['team_id' => $teamId, 'name' => 'Only', 'position' => 4]);

    actingAs($user)
        ->put(route('deals.move', $moved->id), ['status_id' => dealBoardStatusId($teamId, 'Proposal'), 'position' => 99])
        ->assertSessionHasNoErrors();

    expect(dealBoardColumn($teamId, 'Proposal'))->toBe(['Only', 'Moved'])
        ->and(DealEloquentModel::query()->pluck('position', 'name')->all())->toEqual(['Moved' => 1, 'Only' => 0]);
});

it('moves a deal to a lost status only with a reason, and records the reason with the change', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Ada Byrne']);
    $budget = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Budget')->getId()->toString();

    actingAs($user)
        ->put(route('deals.move', $deal->id), ['status_id' => dealBoardStatusId($teamId, 'Lost'), 'position' => 0])
        ->assertSessionHasErrors(['lost_reason_id' => 'Choose why the deal was lost.']);

    expect($deal->fresh()->status_id)->toBe(dealBoardStatusId($teamId, 'Qualification'));

    actingAs($user)
        ->put(route('deals.move', $deal->id), ['status_id' => dealBoardStatusId($teamId, 'Lost'), 'position' => 0, 'lost_reason_id' => $budget])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->status_id->toBe(dealBoardStatusId($teamId, 'Lost'))
        ->lost_reason_id->toBe($budget)
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealStatusChanged->value)->sole()->details)
        ->toEqual(['name' => 'Ada Byrne', 'from' => 'Qualification', 'to' => 'Lost', 'reason' => 'Budget'])
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealUpdated->value)->count())->toBe(0);
});

it('clears a lost deal\'s reason and closed day when it moves back to an open status', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $budget = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Budget')->getId()->toString();
    $deal = DealEloquentModel::factory()->inStatus('Lost')->create(['team_id' => $teamId, 'lost_reason_id' => $budget, 'closed_on' => '2026-12-01']);

    actingAs($user)
        ->put(route('deals.move', $deal->id), ['status_id' => dealBoardStatusId($teamId, 'Demo'), 'position' => 0])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->status_id->toBe(dealBoardStatusId($teamId, 'Demo'))
        ->lost_reason_id->toBeNull()
        ->closed_on->toBeNull()
        ->probability->toBe(25);
});

it('checks the move', function (Closure $move, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($user)
        ->put(route('deals.move', $deal->id), $move($teamId))
        ->assertSessionHasErrors($field);

    expect($deal->fresh()->status_id)->toBe(dealBoardStatusId($teamId, 'Qualification'));
})->with([
    'no status' => [fn (): array => ['position' => 0], 'status_id'],
    "another list's choice" => [fn (string $teamId): array => ['status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadSource, 'Referral')->getId()->toString(), 'position' => 0], 'status_id'],
    'no place' => [fn (string $teamId): array => ['status_id' => dealBoardStatusId($teamId, 'Demo')], 'position'],
    'a place before the first' => [fn (string $teamId): array => ['status_id' => dealBoardStatusId($teamId, 'Demo'), 'position' => -1], 'position'],
]);

it("returns not found for another team's deal", function (): void {
    $other = DealEloquentModel::factory()->create();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->put(route('deals.move', $other->id), ['status_id' => dealBoardStatusId((string) $other->team_id, 'Demo'), 'position' => 0])
        ->assertNotFound();
});

it('forbids someone an access rule stops from updating deals', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->inTeam($teamId)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['deal'], 'actions' => ['update']]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($member)
        ->put(route('deals.move', $deal->id), ['status_id' => dealBoardStatusId($teamId, 'Demo'), 'position' => 0])
        ->assertForbidden();

    expect($deal->fresh()->status_id)->toBe(dealBoardStatusId($teamId, 'Qualification'));
});

it('requires authentication', function (): void {
    $deal = DealEloquentModel::factory()->create();

    put(route('deals.move', $deal->id), ['status_id' => dealBoardStatusId((string) $deal->team_id, 'Demo'), 'position' => 0])
        ->assertRedirect(route('login'));
});
