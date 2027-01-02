<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetInvoiceTool;
use App\User\UserEloquentModel;

it('gives the invoice with its lines and tax', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);
    $invoice = InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'number' => 42, 'status' => 'sent', 'due_on' => now()->subDay()->toDateString()]);
    InvoiceItemEloquentModel::factory()->create(['team_id' => $teamId, 'invoice_id' => $invoice->id, 'description' => 'Site visit', 'quantity' => 2, 'unit_price_in_cents' => 5000]);

    MomCrmServer::actingAs($user)->tool(GetInvoiceTool::class, ['id' => $invoice->id])
        ->assertOk()
        ->assertStructuredContentPaths([
            'number' => 42,
            'company.name' => 'Harbour Dental',
            'subtotal_in_cents' => 10000,
            'tax_in_cents' => 1000,
            'balance_in_cents' => 11000,
            'lines.0.description' => 'Site visit',
            'lines.0.line_total_in_cents' => 10000,
        ]);
});
