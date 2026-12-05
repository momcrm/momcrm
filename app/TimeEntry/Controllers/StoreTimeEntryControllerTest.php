<?php

declare(strict_types=1);

use App\Charge\ChargeEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Product\ProductEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\Ticket\TicketEloquentModel;
use App\TimeEntry\TimeEntryEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

it('logs time on a ticket that is not billed', function (): void {
    travelTo('2026-12-05 10:00:00');
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Member)->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'customer_id' => null]);

    actingAs($member)
        ->post(route('tickets.time.store', $ticket->id), ['minutes' => 75, 'note' => '  Reset the printer queue  '])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1h 15m logged.']);

    expect(TimeEntryEloquentModel::query()->sole())
        ->team_id->toBe($owner->current_team_id)
        ->ticket_id->toBe($ticket->id)
        ->user_id->toBe($member->id)
        ->minutes->toBe(75)
        ->note->toBe('Reset the printer queue')
        ->billable->toBeFalse()
        ->charge_id->toBeNull()
        ->and(TimeEntryEloquentModel::query()->sole()->worked_on->toDateString())->toBe('2026-12-05')
        ->and(ChargeEloquentModel::query()->count())->toBe(0);
});

it("bills billable time to the ticket's company, at a product's hourly price in their currency", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Harbour Dental', 'currency' => 'NZD']);
    $product = ProductEloquentModel::factory()->priced(['AUD' => 15000, 'NZD' => 16000])->create(['team_id' => $owner->current_team_id, 'name' => 'Remote support']);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'customer_id' => $customer->id, 'number' => 42]);

    actingAs($owner)
        ->post(route('tickets.time.store', $ticket->id), ['minutes' => 45, 'worked_on' => '2026-12-03', 'note' => 'Replaced the toner', 'billable' => true, 'product_id' => $product->id])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => "45m logged. It goes on Harbour Dental's next invoice."]);

    $charge = ChargeEloquentModel::query()->sole();

    expect($charge)
        ->customer_id->toBe($customer->id)
        ->product_id->toBe($product->id)
        ->description->toBe('Remote support: 45m on #42, Replaced the toner')
        ->quantity->toBe(1)
        ->unit_price_in_cents->toBe(12000)
        ->currency->toBe('NZD')
        ->and($charge->charged_on->toDateString())->toBe('2026-12-03')
        ->and(TimeEntryEloquentModel::query()->sole())
        ->billable->toBeTrue()
        ->charge_id->toBe($charge->id);
});

it('bills at an hourly price typed in, over what a product says', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $product = ProductEloquentModel::factory()->priced(['AUD' => 15000])->create(['team_id' => $owner->current_team_id]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'customer_id' => $customer->id, 'number' => 7]);

    actingAs($owner)
        ->post(route('tickets.time.store', $ticket->id), ['minutes' => 20, 'billable' => true, 'product_id' => $product->id, 'hourly_price' => '180'])
        ->assertSessionHasNoErrors();

    expect(ChargeEloquentModel::query()->sole())->unit_price_in_cents->toBe(6000);
});

it('checks the time and what billing it needs', function (Closure $input, string $field): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'currency' => 'USD']);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'customer_id' => $customer->id]);

    actingAs($owner)
        ->post(route('tickets.time.store', $ticket->id), [...['minutes' => 30, 'billable' => true, 'hourly_price' => '120'], ...$input($owner->current_team_id, $ticket)])
        ->assertSessionHasErrors($field);

    expect(TimeEntryEloquentModel::query()->count())->toBe(0)
        ->and(ChargeEloquentModel::query()->count())->toBe(0);
})->with([
    'no time' => [fn (): array => ['minutes' => ''], 'minutes'],
    'more than a day' => [fn (): array => ['minutes' => 1441], 'minutes'],
    'no price, and a product not sold in their currency' => [fn (string $teamId): array => ['hourly_price' => '', 'product_id' => ProductEloquentModel::factory()->priced(['AUD' => 100])->create(['team_id' => $teamId])->id], 'hourly_price'],
    "another team's product" => [fn (): array => ['product_id' => ProductEloquentModel::factory()->create()->id], 'product_id'],
    'a ticket with no company' => [function (string $teamId, TicketEloquentModel $ticket): array {
        $ticket->update(['customer_id' => null]);

        return [];
    }, 'billable'],
]);

it("doesn't log time on another team's ticket", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ticket = TicketEloquentModel::factory()->create();

    actingAs($owner)
        ->post(route('tickets.time.store', $ticket->id), ['minutes' => 30])
        ->assertNotFound();

    expect(TimeEntryEloquentModel::query()->count())->toBe(0);
});
