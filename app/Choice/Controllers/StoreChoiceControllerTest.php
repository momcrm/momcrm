<?php

declare(strict_types=1);

use App\Choice\Actions\FindChoice;
use App\Choice\Choice;
use App\Choice\ChoiceListEnum;
use App\Shared\HuePalette;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

it('adds a closed status to the bottom of the list', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('choices.store'), ['list' => 'ticket_status', 'name' => "Won't fix", 'category' => 'closed'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => "Won't fix added."]);

    $added = FindChoice::listForTeam($owner->current_team_id, ChoiceListEnum::TicketStatus)->last();
    expect($added)
        ->getName()->toString()->toBe("Won't fix")
        ->getCategory()->toString()->toBe('closed')
        ->getPosition()->toInteger()->toBe(5)
        ->getIsDefault()->toBoolean()->toBeFalse()
        ->getHue()->toNullableInteger()->toBe(HuePalette::forName('ticket_status', "Won't fix"));
});

it('adds a priority with an icon and no category', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('choices.store'), ['list' => 'ticket_priority', 'name' => 'Someday', 'hue' => 180, 'icon' => 'minus'])
        ->assertSessionHasNoErrors();

    expect(FindChoice::listForTeam($owner->current_team_id, ChoiceListEnum::TicketPriority)->map(fn (Choice $choice): string => $choice->getName()->toString())->all())
        ->toBe(['Urgent', 'High', 'Normal', 'Low', 'Someday']);
});

it('adds a company type', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('choices.store'), ['list' => 'customer_type', 'name' => 'Nonprofit'])
        ->assertSessionHasNoErrors();

    expect(FindChoice::listForTeam($owner->current_team_id, ChoiceListEnum::CustomerType)->map(fn (Choice $choice): string => $choice->getName()->toString())->all())
        ->toBe(['Business', 'Residential', 'Nonprofit']);
});

it('adds a deal status with its probability, and refuses a probability on any other list', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('choices.store'), ['list' => 'deal_status', 'name' => 'Verbal yes', 'category' => 'open', 'probability' => 80])
        ->assertSessionHasNoErrors();

    actingAs($owner)
        ->post(route('choices.store'), ['list' => 'deal_status', 'name' => 'Too likely', 'category' => 'open', 'probability' => 120])
        ->assertSessionHasErrors('probability');

    actingAs($owner)
        ->post(route('choices.store'), ['list' => 'lead_status', 'name' => 'Warm', 'category' => 'open', 'probability' => 40])
        ->assertSessionHasErrors('probability');

    expect(FindChoice::byNameForTeam($owner->current_team_id, ChoiceListEnum::DealStatus, 'Verbal yes')->getProbability()->toNullableInteger())->toBe(80)
        ->and(FindChoice::byNameForTeam($owner->current_team_id, ChoiceListEnum::LeadStatus, 'Warm')->isNull())->toBeTrue();
});

it('needs a category for statuses, refuses one for priorities, and checks the icon and name', function (array $input, string $field): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('choices.store'), [...$input])
        ->assertSessionHasErrors($field);
})->with([
    'status without category' => [['list' => 'ticket_status', 'name' => 'Parked'], 'category'],
    'priority with category' => [['list' => 'ticket_priority', 'name' => 'Someday', 'category' => 'open'], 'category'],
    'unknown icon' => [['list' => 'ticket_priority', 'name' => 'Someday', 'icon' => 'rocket'], 'icon'],
    'taken name' => [['list' => 'ticket_status', 'name' => 'Closed', 'category' => 'closed'], 'name'],
]);

it('forbids members', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)
        ->post(route('choices.store'), ['list' => 'ticket_status', 'name' => 'Parked', 'category' => 'open'])
        ->assertForbidden();
});
