<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetContactTool;
use App\User\UserEloquentModel;

it('gives the contact with their company and deals', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'email' => 'mia@harbour.test', 'receives_invoices' => true]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'contact_id' => $contact->id, 'name' => 'New phones']);

    MomCrmServer::actingAs($user)->tool(GetContactTool::class, ['id' => $contact->id])
        ->assertOk()
        ->assertStructuredContentPaths([
            'email' => 'mia@harbour.test',
            'receives_invoices' => true,
            'company.name' => 'Harbour Dental',
            'deals.0.id' => $deal->id,
            'deals.0.name' => 'New phones',
            'deals.0.status.id' => $deal->status_id,
        ]);
});
