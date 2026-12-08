<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceEloquentModel;
use App\Choice\ChoiceListEnum;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\DealEloquentModel;
use App\Deal\Notifications\DealAssignedNotification;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

function dealStatusId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::DealStatus, $name)->getId()->toString();
}

function dealLostReasonId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, $name)->getId()->toString();
}

it('changes only the fields sent, records their names and goes back', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Northwind website', 'amount_in_cents' => 100_000, 'expected_close_on' => '2027-01-31']);

    actingAs($user)
        ->from(route('deals.index'))
        ->patch(route('deals.patch', $deal->id), ['amount_in_cents' => 250_000, 'customer_id' => $customer->id, 'expected_close_on' => ''])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('deals.index');

    expect($deal->fresh())
        ->name->toBe('Northwind website')
        ->amount_in_cents->toBe(250_000)
        ->customer_id->toBe($customer->id)
        ->expected_close_on->toBeNull()
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealUpdated->value)->sole())
        ->subject_id->toBe($deal->id)
        ->details->toEqual(['name' => 'Northwind website', 'fields' => ['Company', 'Amount', 'Expected close']]);
});

it("takes the new status's probability, and records the change of status alone", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Northwind website', 'probability' => 15]);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Proposal')])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->status_id->toBe(dealStatusId($teamId, 'Proposal'))
        ->probability->toBe(50)
        ->closed_on->toBeNull()
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealStatusChanged->value)->sole())
        ->details->toEqual(['name' => 'Northwind website', 'from' => 'Qualification', 'to' => 'Proposal', 'reason' => null])
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealUpdated->value)->exists())->toBeFalse();
});

it('keeps its probability when the new status has none', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    ChoiceEloquentModel::query()->whereKey(dealStatusId($teamId, 'Demo'))->update(['probability' => null]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'probability' => 15]);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Demo')])
        ->assertSessionHasNoErrors();

    expect($deal->fresh()->probability)->toBe(15);
});

it('closes a deal on the day it is won, keeps that day when it moves between closed statuses, and opens it again', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId]);

    $this->travelTo('2026-12-08 10:00:00');
    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Won')])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->probability->toBe(100)
        ->closed_on->toBe('2026-12-08');

    $this->travelTo('2026-12-20 10:00:00');
    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Lost'), 'lost_reason_id' => dealLostReasonId($teamId, 'Budget')])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->probability->toBe(0)
        ->closed_on->toBe('2026-12-08')
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealStatusChanged->value)->latest('id')->first()?->details)
        ->toEqual(['name' => $deal->name, 'from' => 'Won', 'to' => 'Lost', 'reason' => 'Budget']);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Negotiation')])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->probability->toBe(70)
        ->closed_on->toBeNull()
        ->lost_reason_id->toBeNull();
});

it('moves a deal to a lost status with a reason, or with notes for the reason Other', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Lost')])
        ->assertSessionHasErrors(['lost_reason_id' => 'Choose why the deal was lost.']);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Lost'), 'lost_reason_id' => dealLostReasonId($teamId, 'Other')])
        ->assertSessionHasErrors(['lost_notes' => 'Say why the deal was lost.']);

    expect($deal->fresh()->status_id)->toBe(dealStatusId($teamId, 'Qualification'));

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['status_id' => dealStatusId($teamId, 'Lost'), 'lost_reason_id' => dealLostReasonId($teamId, 'Other'), 'lost_notes' => 'Bought elsewhere'])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->status_id->toBe(dealStatusId($teamId, 'Lost'))
        ->lost_reason_id->toBe(dealLostReasonId($teamId, 'Other'))
        ->lost_notes->toBe('Bought elsewhere');
});

it('keeps a lost deal lost when another field changes', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $deal = DealEloquentModel::factory()->inStatus('Lost')->create(['team_id' => $teamId, 'lost_reason_id' => dealLostReasonId($teamId, 'Budget')]);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['name' => 'Renamed'])
        ->assertSessionHasNoErrors();

    expect($deal->fresh())
        ->name->toBe('Renamed')
        ->lost_reason_id->toBe(dealLostReasonId($teamId, 'Budget'));
});

it("keeps a deal's status once it is archived, but won't move another deal to it", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $demo = dealStatusId($teamId, 'Demo');
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'status_id' => $demo]);
    $other = DealEloquentModel::factory()->create(['team_id' => $teamId]);
    ChoiceEloquentModel::query()->whereKey($demo)->update(['archived_at' => now()]);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['name' => 'Renamed'])
        ->assertSessionHasNoErrors();

    actingAs($user)
        ->patch(route('deals.patch', $other->id), ['status_id' => $demo])
        ->assertSessionHasErrors(['status_id' => "Choose one of your team's deal statuses."]);
});

it('records a new owner and tells them, unless they gave it to themselves', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teammate = UserEloquentModel::factory()->inTeam($user->current_team_id)->create(['name' => 'Kim Lowe']);
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Northwind website']);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['owner_id' => $teammate->id])
        ->assertSessionHasNoErrors();

    expect($deal->fresh()->owner_id)->toBe($teammate->id)
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealAssigned->value)->sole()->details)
        ->toEqual(['name' => 'Northwind website', 'assignee' => 'Kim Lowe']);
    Notification::assertSentTo($teammate, DealAssignedNotification::class);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['owner_id' => $user->id])
        ->assertSessionHasNoErrors();

    Notification::assertNotSentTo($user, DealAssignedNotification::class);
});

it('sets one custom field value, leaving the others as they are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $kept = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->create(['team_id' => $teamId]);
    $set = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->select(['Hot', 'Cold'])->create(['team_id' => $teamId, 'name' => 'Temperature']);
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [$kept->id => 'kept']]);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['custom_fields' => [$set->id => 'nope']])
        ->assertSessionHasErrors(["custom_fields.{$set->id}" => 'The selected Temperature is invalid.']);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), ['custom_fields' => [$set->id => $set->options[0]['id']]])
        ->assertSessionHasNoErrors();

    expect($deal->fresh()->custom_fields)->toEqual([$kept->id => 'kept', $set->id => $set->options[0]['id']]);
});

it('checks a change with the rules of the new-deal form', function (Closure $change, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Northwind']);

    actingAs($user)
        ->patch(route('deals.patch', $deal->id), $change())
        ->assertSessionHasErrors($field);

    expect($deal->fresh()->name)->toBe('Northwind');
})->with([
    'no name' => [fn (): array => ['name' => ''], 'name'],
    'no currency' => [fn (): array => ['currency' => ''], 'currency'],
    'a probability below 0' => [fn (): array => ['probability' => -5], 'probability'],
    "another team's company" => [fn (): array => ['customer_id' => CustomerEloquentModel::factory()->create()->id], 'customer_id'],
    'an owner outside the team' => [fn (): array => ['owner_id' => UserEloquentModel::factory()->create()->id], 'owner_id'],
]);

it("returns not found for another team's deal", function (): void {
    $other = DealEloquentModel::factory()->create(['name' => 'Theirs']);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->patch(route('deals.patch', $other->id), ['name' => 'Mine'])
        ->assertNotFound();

    expect($other->fresh()->name)->toBe('Theirs');
});

it('forbids someone an access rule stops from updating deals', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['update']]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Northwind']);

    actingAs($member)
        ->patch(route('deals.patch', $deal->id), ['name' => 'Renamed'])
        ->assertForbidden();

    expect($deal->fresh()->name)->toBe('Northwind');
});

it('requires authentication', function (): void {
    $deal = DealEloquentModel::factory()->create(['name' => 'Northwind']);

    patch(route('deals.patch', $deal->id), ['name' => 'Renamed'])->assertRedirect(route('login'));

    expect($deal->fresh()->name)->toBe('Northwind');
});
