<?php

declare(strict_types=1);

use App\Asset\AssetEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetCompanyTool;
use App\User\UserEloquentModel;
use Illuminate\Testing\Fluent\AssertableJson;

it('gives the company with what it owes and how many records it has, without its secrets', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental', 'notes' => 'Park at the back.']);
    ContactEloquentModel::factory()->count(2)->create(['team_id' => $teamId, 'customer_id' => $company->id]);
    AssetEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id]);
    $invoice = InvoiceEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'number' => 42, 'status' => 'sent', 'due_on' => now()->subDay()->toDateString()]);
    InvoiceItemEloquentModel::factory()->create(['team_id' => $teamId, 'invoice_id' => $invoice->id, 'description' => 'Site visit', 'quantity' => 2, 'unit_price_in_cents' => 5000]);

    MomCrmServer::actingAs($user)->tool(GetCompanyTool::class, ['id' => $company->id])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json) => $json
            ->where('name', 'Harbour Dental')
            ->where('notes', 'Park at the back.')
            ->where('owes_in_cents', 11000)
            ->where('counts.contacts', 2)
            ->where('counts.assets', 1)
            ->where('counts.invoices', 1)
            ->missing('counts.secrets')
            ->etc());
});
