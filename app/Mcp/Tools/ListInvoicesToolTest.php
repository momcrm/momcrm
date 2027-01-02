<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListInvoicesTool;
use App\User\UserEloquentModel;

it('finds an invoice by its number, with what is still owing', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);
    $invoice = InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'number' => 42, 'status' => 'sent', 'due_on' => now()->subDay()->toDateString()]);
    InvoiceItemEloquentModel::factory()->create(['team_id' => $teamId, 'invoice_id' => $invoice->id, 'description' => 'Site visit', 'quantity' => 2, 'unit_price_in_cents' => 5000]);
    InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'number' => 43]);

    MomCrmServer::actingAs($user)->tool(ListInvoicesTool::class, ['number' => 'INV-0042'])
        ->assertOk()
        ->assertStructuredContentPaths([
            'total' => 1,
            'invoices.0.id' => $invoice->id,
            'invoices.0.is_overdue' => true,
            'invoices.0.total_in_cents' => 11000,
            'invoices.0.balance_in_cents' => 11000,
            'invoices.0.company' => ['id' => $company->id, 'name' => 'Harbour Dental'],
        ]);
});

it('narrows by status and company', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $other = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $sent = InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'status' => 'sent']);
    InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'status' => 'draft']);
    InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $other->id, 'status' => 'sent']);

    MomCrmServer::actingAs($user)->tool(ListInvoicesTool::class, ['status' => 'sent', 'company_id' => $company->id])
        ->assertOk()
        ->assertStructuredContentPaths(['total' => 1, 'invoices.0.id' => $sent->id]);
});
