<?php

declare(strict_types=1);

use App\Customer\CustomerEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListCompaniesTool;
use App\User\UserEloquentModel;

it('narrows by the filters and says what each company owes', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental', 'status' => 'active']);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Cafe', 'status' => 'inactive']);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Bayside Motors', 'status' => 'active']);
    $invoice = InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'number' => 42, 'status' => 'sent', 'due_on' => now()->subDay()->toDateString()]);
    InvoiceItemEloquentModel::factory()->create(['team_id' => $teamId, 'invoice_id' => $invoice->id, 'description' => 'Site visit', 'quantity' => 2, 'unit_price_in_cents' => 5000]);

    MomCrmServer::actingAs($user)->tool(ListCompaniesTool::class, ['query' => 'harbour', 'status' => 'active'])
        ->assertOk()
        ->assertStructuredContentPaths([
            'total' => 1,
            'companies.0.id' => $company->id,
            'companies.0.name' => 'Harbour Dental',
            'companies.0.owes_in_cents' => 11000,
            'companies.0.overdue_in_cents' => 11000,
            'companies.0.url' => route('customers.show', $company->id),
        ]);
});
