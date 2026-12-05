<?php

declare(strict_types=1);

use App\Charge\ChargeEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\TimeEntry\TimeEntryEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertModelMissing;

it('deletes time, with the charge waiting to bill it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'customer_id' => $customer->id]);
    $charge = ChargeEloquentModel::factory()->forCustomer($customer)->create();
    $entry = TimeEntryEloquentModel::factory()->forTicket($ticket)->create(['minutes' => 90, 'billable' => true, 'charge_id' => $charge->id]);

    actingAs($owner)
        ->delete(route('time-entries.destroy', $entry->id))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1h 30m deleted.']);

    assertModelMissing($entry);
    assertModelMissing($charge);
});

it('keeps time that is on an invoice', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'customer_id' => $customer->id]);
    $charge = ChargeEloquentModel::factory()->forCustomer($customer)->create();
    $invoice = InvoiceEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'customer_id' => $customer->id]);
    InvoiceItemEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'invoice_id' => $invoice->id, 'charge_id' => $charge->id]);
    $entry = TimeEntryEloquentModel::factory()->forTicket($ticket)->create(['billable' => true, 'charge_id' => $charge->id]);

    actingAs($owner)
        ->delete(route('time-entries.destroy', $entry->id))
        ->assertSessionHasErrors('time_entry');

    expect($entry->fresh())->not->toBeNull()
        ->and($charge->fresh())->not->toBeNull();
});

it("doesn't delete another team's time", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $entry = TimeEntryEloquentModel::factory()->create();

    actingAs($owner)
        ->delete(route('time-entries.destroy', $entry->id))
        ->assertNotFound();

    expect($entry->fresh())->not->toBeNull();
});
