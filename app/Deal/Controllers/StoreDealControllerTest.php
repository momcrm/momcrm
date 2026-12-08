<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\DealEloquentModel;
use App\Deal\Notifications\DealAssignedNotification;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

function newDealStatusId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::DealStatus, $name)->getId()->toString();
}

it("adds a deal in the team's default status at the top of its column, with that status's probability, records it and opens it", function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $waiting = DealEloquentModel::factory()->create(['team_id' => $teamId, 'position' => 0]);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'currency' => 'NZD']);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customer->id]);

    $response = actingAs($user)->post(route('deals.store'), [
        'name' => 'Northwind website',
        'customer_id' => $customer->id,
        'contact_id' => $contact->id,
        'amount_in_cents' => 1_250_000,
        'currency' => '',
        'expected_close_on' => '2027-01-31',
        'owner_id' => $user->id,
    ]);

    $deal = DealEloquentModel::query()->whereKeyNot($waiting->id)->sole();
    $response->assertSessionHasNoErrors()->assertRedirectToRoute('deals.show', $deal->id);

    expect($deal)
        ->team_id->toBe($teamId)
        ->name->toBe('Northwind website')
        ->customer_id->toBe($customer->id)
        ->contact_id->toBe($contact->id)
        ->amount_in_cents->toBe(1_250_000)
        ->currency->toBe('NZD')
        ->probability->toBe(10)
        ->closed_on->toBeNull()
        ->owner_id->toBe($user->id)
        ->status_id->toBe(newDealStatusId($teamId, 'Qualification'))
        ->position->toBe(0)
        ->and($deal->expected_close_on)->toBe('2027-01-31')
        ->and($waiting->fresh()->position)->toBe(1)
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::DealCreated->value)->sole())
        ->subject_type->toBe('deal')
        ->subject_id->toBe($deal->id)
        ->details->toEqual(['name' => 'Northwind website']);
    Notification::assertNothingSent();
});

it("keeps a probability that was given, and takes the app's currency when there is no company", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->post(route('deals.store'), ['name' => 'Walk-in', 'probability' => 35])
        ->assertSessionHasNoErrors();

    expect(DealEloquentModel::query()->sole())
        ->probability->toBe(35)
        ->currency->toBe('AUD');
});

it('closes a deal added already won today', function (): void {
    $this->travelTo('2026-12-08 10:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    actingAs($user)
        ->post(route('deals.store'), ['name' => 'Signed', 'status_id' => newDealStatusId($teamId, 'Won')])
        ->assertSessionHasNoErrors();

    $deal = DealEloquentModel::query()->sole();

    expect($deal->probability)->toBe(100)
        ->and($deal->closed_on)->toBe('2026-12-08');
});

it('tells the owner when someone else gives them the new deal', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teammate = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();

    actingAs($user)
        ->post(route('deals.store'), ['name' => 'Northwind', 'owner_id' => $teammate->id])
        ->assertSessionHasNoErrors();

    $deal = DealEloquentModel::query()->sole();

    Notification::assertSentTo($teammate, DealAssignedNotification::class, fn (DealAssignedNotification $notification): bool => $notification->toArray($teammate) === [
        'kind' => 'assignment',
        'team_id' => $user->current_team_id,
        'actor_id' => $user->id,
        'actor_name' => $user->name,
        'subject_type' => 'deal',
        'subject_id' => $deal->id,
        'number' => 0,
        'title' => 'Northwind',
        'project_name' => 'Deals',
        'message' => 'gave you a deal',
        'excerpt' => null,
    ]);
});

it('adds a lost deal with its reason, and sets custom fields', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $budget = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Budget')->getId()->toString();
    $sizeField = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->create(['team_id' => $teamId]);

    actingAs($user)
        ->post(route('deals.store'), ['name' => 'Gone', 'status_id' => newDealStatusId($teamId, 'Lost'), 'lost_reason_id' => $budget, 'custom_fields' => [$sizeField->id => 'Small']])
        ->assertSessionHasNoErrors();

    expect(DealEloquentModel::query()->sole())
        ->status_id->toBe(newDealStatusId($teamId, 'Lost'))
        ->lost_reason_id->toBe($budget)
        ->probability->toBe(0)
        ->custom_fields->toEqual([$sizeField->id => 'Small']);
});

it('checks a new deal', function (Closure $values, array $errors): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->post(route('deals.store'), $values((string) $user->current_team_id))
        ->assertSessionHasErrors($errors);

    expect(DealEloquentModel::query()->count())->toBe(0);
})->with([
    'no name' => [fn (): array => ['name' => ' '], ['name' => 'Give the deal a name.']],
    "another team's company" => [fn (): array => ['name' => 'Deal', 'customer_id' => CustomerEloquentModel::factory()->create()->id], ['customer_id' => "Choose one of your team's companies."]],
    "another team's contact" => [fn (): array => ['name' => 'Deal', 'contact_id' => ContactEloquentModel::factory()->create()->id], ['contact_id' => "Choose one of your team's contacts."]],
    'a negative amount' => [fn (): array => ['name' => 'Deal', 'amount_in_cents' => -1], ['amount_in_cents']],
    'a probability over 100' => [fn (): array => ['name' => 'Deal', 'probability' => 101], ['probability' => 'A probability is at most 100%.']],
    'a currency the app does not know' => [fn (): array => ['name' => 'Deal', 'currency' => 'XYZ'], ['currency']],
    'an expected close that is not a day' => [fn (): array => ['name' => 'Deal', 'expected_close_on' => 'soon'], ['expected_close_on']],
    'a lead status as its status' => [fn (string $teamId): array => ['name' => 'Deal', 'status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'New')->getId()->toString()], ['status_id' => "Choose one of your team's deal statuses."]],
    'an owner outside the team' => [fn (): array => ['name' => 'Deal', 'owner_id' => UserEloquentModel::factory()->create()->id], ['owner_id' => 'Choose someone in your team.']],
    'a lost status with no reason' => [fn (string $teamId): array => ['name' => 'Deal', 'status_id' => newDealStatusId($teamId, 'Lost')], ['lost_reason_id' => 'Choose why the deal was lost.']],
    'the reason Other with no notes' => [fn (string $teamId): array => [
        'name' => 'Deal',
        'status_id' => newDealStatusId($teamId, 'Lost'),
        'lost_reason_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Other')->getId()->toString(),
        'lost_notes' => '  ',
    ], ['lost_notes' => 'Say why the deal was lost.']],
]);

it('forbids someone an access rule stops from adding deals', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['create']]);

    actingAs($member)
        ->post(route('deals.store'), ['name' => 'Deal'])
        ->assertForbidden();

    expect(DealEloquentModel::query()->count())->toBe(0);
});

it('requires authentication', function (): void {
    post(route('deals.store'), ['name' => 'Deal'])->assertRedirect(route('login'));

    expect(DealEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
