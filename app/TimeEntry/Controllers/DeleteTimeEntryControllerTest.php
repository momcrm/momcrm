<?php

declare(strict_types=1);

use App\Charge\ChargeEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\Ticket\Ticket;
use App\Ticket\TicketEloquentModel;
use App\TimeEntry\TicketTime;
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

it("lets a member delete their own time, not someone else's", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $own = TimeEntryEloquentModel::factory()->forTicket($ticket)->create(['user_id' => $member->id]);
    $colleagues = TimeEntryEloquentModel::factory()->forTicket($ticket)->create(['user_id' => $owner->id]);

    actingAs($member)->delete(route('time-entries.destroy', $colleagues->id))->assertForbidden();
    actingAs($member)->delete(route('time-entries.destroy', $own->id))->assertSessionHasNoErrors();

    assertModelMissing($own);
    expect($colleagues->fresh())->not->toBeNull();
});

it("lets an admin delete someone else's time, as they correct other people's time", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Admin)->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $entry = TimeEntryEloquentModel::factory()->forTicket($ticket)->create(['user_id' => $owner->id]);

    actingAs($admin)->delete(route('time-entries.destroy', $entry->id))->assertSessionHasNoErrors();

    assertModelMissing($entry);
});

it('offers a member the delete button on their own time only', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $own = TimeEntryEloquentModel::factory()->forTicket($ticket)->create(['user_id' => $member->id]);
    $colleagues = TimeEntryEloquentModel::factory()->forTicket($ticket)->create(['user_id' => $owner->id]);

    actingAs($member);
    $entries = collect(TicketTime::forTicket(Ticket::fromEloquentModel($ticket), $member)['entries'])->keyBy('id');

    expect($entries[$own->id]['can_delete'])->toBeTrue()
        ->and($entries[$colleagues->id]['can_delete'])->toBeFalse();
});
